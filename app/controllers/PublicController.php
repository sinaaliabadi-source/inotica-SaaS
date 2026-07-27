<?php

declare(strict_types=1);

final class PublicController
{
    private Product $products;
    private Seller $sellers;
    private Need $needs;
    private Lead $leads;

    public function __construct(private readonly PDO $db, private readonly Auth $auth)
    {
        $this->products = new Product($db);
        $this->sellers = new Seller($db);
        $this->needs = new Need($db);
        $this->leads = new Lead($db);
    }

    public function home(): void
    {
        $featured = $this->products->featured();
        $this->view('home', ['pageTitle'=>'خرید سیستم آماده و مطمئن', 'featured'=>$featured]);
    }

    public function products(): void
    {
        $allowed = [
            'evaluation'=>['','unverified','tested','audited'], 'license'=>['','personal','commercial','agency'],
            'deployment'=>['','shared','vps','cloud'], 'sort'=>['newest','price_asc','price_desc','popular'],
        ];
        $filters = [
            'q'=>$this->getString('q', 100), 'category'=>$this->getString('category', 140),
            'evaluation'=>$this->allowedGet('evaluation', $allowed['evaluation']), 'license'=>$this->allowedGet('license', $allowed['license']),
            'deployment'=>$this->allowedGet('deployment', $allowed['deployment']), 'sort'=>$this->allowedGet('sort', $allowed['sort']) ?: 'newest',
            'min_price'=>$this->getNumber('min_price'), 'max_price'=>$this->getNumber('max_price'),
        ];
        $page = max(1, (int) (filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1));
        $result = $this->products->paginate($filters, $page);
        if ($page > $result['pages']) {
            $page = $result['pages'];
            $result = $this->products->paginate($filters, $page);
        }
        $this->view('products/index', ['pageTitle'=>'محصولات آماده', 'filters'=>$filters, 'result'=>$result, 'categories'=>$this->products->categories()]);
    }

    public function product(string $slug): void
    {
        if (!preg_match('/^[a-z0-9-]{1,220}$/', $slug)) { $this->notFound(); }
        $product = $this->products->findBySlug($slug);
        if ($product === null) { $this->notFound(); }
        $this->view('products/show', ['pageTitle'=>$product['title'], 'product'=>$product]);
    }

    public function seller(string $slug): void
    {
        if (!preg_match('/^[a-z0-9-]{1,180}$/', $slug)) { $this->notFound(); }
        $seller = $this->sellers->findBySlug($slug);
        if ($seller === null) { $this->notFound(); }
        $this->view('sellers/show', ['pageTitle'=>$seller['brand_name'], 'seller'=>$seller]);
    }

    public function needs(): void
    {
        $status = $this->allowedGet('status', ['', 'open', 'reviewing', 'building']);
        $business = $this->getString('business', 100);
        $this->view('needs/index', ['pageTitle'=>'سیستم‌یاب', 'needs'=>$this->needs->all($status, $business), 'status'=>$status, 'business'=>$business]);
    }

    public function becomeSeller(): void
    {
        $this->view('become-seller', ['pageTitle'=>'فروشنده شو']);
    }

    public function consultation(): void
    {
        Csrf::requireValid($this->post('_csrf'));
        $this->guardRate('consultation');
        $data = $this->leadData('consultation', 'home-consultation');
        if ($data === null) { $this->redirect('/#consultation', 'لطفاً نام و شماره موبایل معتبر وارد کنید.', 'error'); }
        $this->leads->create($data); RateLimiter::hit('consultation');
        $this->redirect('/#consultation', 'درخواست شما ثبت شد؛ به‌زودی با شما تماس می‌گیریم.');
    }

    public function sellerLead(): void
    {
        Csrf::requireValid($this->post('_csrf'));
        $this->guardRate('seller-lead');
        $data = $this->leadData('seller', 'become-seller');
        if ($data === null) { $this->redirect('/become-a-seller#seller-form', 'اطلاعات ضروری را کامل کنید.', 'error'); }
        $this->leads->create($data); RateLimiter::hit('seller-lead');
        $this->redirect('/become-a-seller#seller-form', 'درخواست بررسی محصول شما ثبت شد.');
    }

    public function createNeed(): void
    {
        Csrf::requireValid($this->post('_csrf')); $this->guardRate('create-need');
        $data = [
            'title'=>$this->post('title', 190), 'business_type'=>$this->post('business_type', 120), 'description'=>$this->post('description', 3000),
            'budget_min'=>$this->postInt('budget_min'), 'budget_max'=>$this->postInt('budget_max'),
            'contact_name'=>$this->post('contact_name', 120), 'contact_mobile'=>$this->post('contact_mobile', 20),
        ];
        if (in_array('', [$data['title'],$data['business_type'],$data['description'],$data['contact_name']], true) || !preg_match('/^09\d{9}$/', $data['contact_mobile']) || $data['budget_min'] < 0 || $data['budget_max'] < $data['budget_min']) {
            $this->redirect('/needs#new-need', 'اطلاعات نیاز یا بازه بودجه معتبر نیست.', 'error');
        }
        $this->needs->create($data); RateLimiter::hit('create-need');
        $this->redirect('/needs#new-need', 'نیاز شما با موفقیت روی بورد ثبت شد.');
    }

    public function proposal(): void
    {
        Csrf::requireValid($this->post('_csrf'));
        if (!$this->auth->hasRole('seller')) { $this->redirect('/admin/login', 'برای ارسال پیشنهاد با حساب فروشنده وارد شوید.', 'error'); }
        $seller = $this->db->prepare('SELECT id FROM sellers WHERE user_id=:user_id LIMIT 1');
        $seller->execute(['user_id'=>$this->auth->user()['id']]);
        $sellerId = (int) $seller->fetchColumn();
        $needId=$this->postInt('need_id'); $amount=$this->postInt('amount'); $days=$this->postInt('delivery_days'); $message=$this->post('message', 2000);
        if (!$sellerId || !$needId || $amount <= 0 || $days <= 0 || $message === '') { $this->redirect('/needs', 'پیشنهاد کامل نیست.', 'error'); }
        $this->needs->propose($needId, $sellerId, $amount, $days, $message);
        $this->redirect('/needs', 'پیشنهاد شما ثبت شد.');
    }

    public function askSeller(string $slug): void
    {
        Csrf::requireValid($this->post('_csrf')); $this->guardRate('ask-seller');
        $product = $this->products->findBySlug($slug);
        if ($product === null) { $this->notFound(); }
        $name=$this->post('name',120); $email=filter_var($this->post('email',190), FILTER_VALIDATE_EMAIL); $message=$this->post('message',3000);
        if ($name==='' || !is_string($email) || $message==='') { $this->redirect('/product/'.$slug.'#question', 'اطلاعات پرسش کامل نیست.', 'error'); }
        $code='T-'.strtoupper(bin2hex(random_bytes(6)));
        $this->db->beginTransaction();
        $ticket=$this->db->prepare("INSERT INTO tickets (seller_id,product_id,ticket_code,subject,guest_name,guest_email,status) VALUES (:seller_id,:product_id,:code,:subject,:name,:email,'open')");
        $ticket->execute(['seller_id'=>$product['seller_id'],'product_id'=>$product['id'],'code'=>$code,'subject'=>'پرسش درباره '.$product['title'],'name'=>$name,'email'=>$email]);
        $ticketId=(int)$this->db->lastInsertId();
        $ticketMessage=$this->db->prepare("INSERT INTO ticket_messages (ticket_id,sender_type,message) VALUES (:ticket_id,'guest',:message)");
        $ticketMessage->execute(['ticket_id'=>$ticketId,'message'=>$message]);
        $this->db->commit(); RateLimiter::hit('ask-seller');
        $this->redirect('/product/'.$slug.'#question', 'پرسش شما با کد '.$code.' ثبت شد.');
    }

    private function view(string $name, array $data): void
    {
        extract($data, EXTR_SKIP); $flash=$_SESSION['_flash'] ?? null; unset($_SESSION['_flash']);
        require dirname(__DIR__).'/views/'.$name.'.php';
    }

    private function leadData(string $type, string $source): ?array
    {
        $name=$this->post('name',120); $mobile=$this->post('mobile',20); $email=$this->post('email',190);
        if ($name==='' || !preg_match('/^09\d{9}$/', $mobile) || ($email!=='' && !filter_var($email,FILTER_VALIDATE_EMAIL))) return null;
        return ['type'=>$type,'name'=>$name,'mobile'=>$mobile,'email'=>$email?:null,'company'=>$this->post('company',150)?:null,'message'=>$this->post('message',3000)?:null,'source'=>$source,'ip_hash'=>hash('sha256',($_SERVER['REMOTE_ADDR']??'unknown').'|inotica')];
    }

    private function guardRate(string $key): void
    {
        if (RateLimiter::tooManyAttempts($key)) { http_response_code(429); exit('تعداد درخواست‌ها بیش از حد مجاز است. کمی بعد تلاش کنید.'); }
    }

    private function getString(string $key, int $max): string { $v=filter_input(INPUT_GET,$key,FILTER_UNSAFE_RAW); return is_string($v)?mb_substr(trim($v),0,$max):''; }
    private function getNumber(string $key): string { $v=filter_input(INPUT_GET,$key,FILTER_VALIDATE_INT); return $v!==false && $v!==null && $v>=0?(string)$v:''; }
    private function allowedGet(string $key, array $allowed): string { $v=$this->getString($key,140); return in_array($v,$allowed,true)?$v:''; }
    private function post(string $key, int $max=100): string { $v=$_POST[$key]??''; return is_string($v)?mb_substr(trim($v),0,$max):''; }
    private function postInt(string $key): int { $v=filter_input(INPUT_POST,$key,FILTER_VALIDATE_INT); return $v===false||$v===null?0:max(0,$v); }
    private function redirect(string $path, string $message, string $type='success'): never { $_SESSION['_flash']=['message'=>$message,'type'=>$type]; header('Location: '.base_url($path)); exit; }
    private function notFound(): never { http_response_code(404); require dirname(__DIR__).'/views/errors/404.php'; exit; }
}
