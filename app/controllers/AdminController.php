<?php

declare(strict_types=1);

final class AdminController
{
    private AdminRepository $repository;

    public function __construct(private readonly PDO $db, private readonly Auth $auth, private readonly array $config)
    {
        $this->repository=new AdminRepository($db);
    }

    public function dashboard(): void { $this->guard();$this->view('dashboard',['pageTitle'=>'داشبورد','counts'=>$this->repository->dashboard()]); }
    public function products(): void { $this->guard();$this->view('products/index',['pageTitle'=>'مدیریت محصولات','items'=>$this->repository->products()]); }
    public function createProduct(): void { $this->guard();$this->productForm(null); }
    public function editProduct(string $id): void { $this->guard();$this->productForm($this->id($id)); }

    public function storeProduct(): void { $this->guardPost();$this->persistProduct(null); }
    public function updateProduct(string $id): void { $this->guardPost();$this->persistProduct($this->id($id)); }
    public function archiveProduct(string $id): void { $this->guardPost();$this->repository->archiveProduct($this->id($id));$this->redirect('/admin/products','محصول بایگانی شد.'); }

    public function evaluation(string $id): void
    {
        $this->guard();$productId=$this->id($id);$product=$this->repository->product($productId);if(!$product)$this->notFound();
        $this->view('products/evaluation',['pageTitle'=>'گزارش ارزیابی','product'=>$product,'report'=>$this->repository->evaluation($productId)]);
    }

    public function saveEvaluation(string $id): void
    {
        $this->guardPost();$productId=$this->id($id);$allowed=['pending','passed','warning','failed'];$data=[];
        foreach(['security','installation','database','documentation'] as $part){$status=$this->post($part.'_status',20);$data[$part.'_status']=in_array($status,$allowed,true)?$status:'pending';$data[$part.'_notes']=$this->post($part.'_notes',5000);}
        $this->repository->saveEvaluation($productId,$data,(int)$this->auth->user()['id']);
        $this->redirect('/admin/products/'.$productId.'/evaluation','گزارش ارزیابی ذخیره شد.');
    }

    public function uploadProductFile(string $id): void
    {
        $this->guardPost();$productId=$this->id($id);if(!$this->repository->product($productId))$this->notFound();
        $upload=$_FILES['product_file']??null;
        if(!is_array($upload)||($upload['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||!is_uploaded_file((string)$upload['tmp_name']))$this->redirect('/admin/products/'.$productId.'/edit','آپلود فایل ناموفق بود.','error');
        $original=basename(str_replace('\\','/',(string)$upload['name']));$extension=mb_strtolower(pathinfo($original,PATHINFO_EXTENSION));
        if(!in_array($extension,['zip'],true)||(int)$upload['size']>104857600)$this->redirect('/admin/products/'.$productId.'/edit','فقط ZIP تا حجم ۱۰۰ مگابایت مجاز است.','error');
        $mime=(new finfo(FILEINFO_MIME_TYPE))->file((string)$upload['tmp_name']);
        $handle=fopen((string)$upload['tmp_name'],'rb');$signature=is_resource($handle)?fread($handle,4):'';if(is_resource($handle))fclose($handle);
        if(!in_array($mime,['application/zip','application/x-zip-compressed','application/octet-stream'],true)||!in_array($signature,["PK\x03\x04","PK\x05\x06","PK\x07\x08"],true))$this->redirect('/admin/products/'.$productId.'/edit','نوع واقعی فایل مجاز نیست.','error');
        $relative='products/'.$productId.'/'.$this->randomName().'.zip';$storage=rtrim((string)$this->config['app']['storage_path'],'/');$directory=$storage.'/products/'.$productId;
        if(!is_dir($directory)&&!mkdir($directory,0750,true)&&!is_dir($directory))throw new RuntimeException('ساخت پوشه ذخیره‌سازی ممکن نیست.');
        $destination=$storage.'/'.$relative;if(!move_uploaded_file((string)$upload['tmp_name'],$destination))throw new RuntimeException('انتقال فایل ممکن نیست.');chmod($destination,0640);
        $this->repository->saveProductFile($productId,['original_name'=>mb_substr($original,0,255),'storage_path'=>$relative,'mime_type'=>$mime,'file_size'=>(int)$upload['size'],'version'=>$this->post('version',50)?:null,'checksum'=>hash_file('sha256',$destination)]);
        $this->redirect('/admin/products/'.$productId.'/edit','فایل امن محصول ذخیره شد.');
    }

    public function sellers(): void { $this->guard();$this->view('sellers',['pageTitle'=>'فروشنده‌ها','items'=>$this->repository->sellers()]); }
    public function sellerStatus(string $id): void { $this->guardPost();$this->repository->updateStatus('users',$this->id($id),$this->post('status',20));$this->redirect('/admin/sellers','وضعیت فروشنده تغییر کرد.'); }
    public function sellerVerification(string $id): void { $this->guardPost();$this->repository->setSellerVerification($this->id($id),$this->post('verified',1)==='1');$this->redirect('/admin/sellers','وضعیت تأیید فروشنده تغییر کرد.'); }
    public function orders(): void { $this->guard();$this->view('orders',['pageTitle'=>'سفارش‌ها','items'=>$this->repository->orders()]); }
    public function orderStatus(string $id): void { $this->guardPost();$this->repository->updateStatus('orders',$this->id($id),$this->post('status',20));$this->redirect('/admin/orders','وضعیت سفارش تغییر کرد.'); }
    public function needs(): void { $this->guard();$this->view('needs',['pageTitle'=>'نیازها و پیشنهادها','items'=>$this->repository->needs()]); }
    public function needStatus(string $id): void { $this->guardPost();$this->repository->updateStatus('needs',$this->id($id),$this->post('status',20));$this->redirect('/admin/needs','وضعیت نیاز تغییر کرد.'); }
    public function proposals(string $id): void { $this->guard();$needId=$this->id($id);$this->view('proposals',['pageTitle'=>'پیشنهادهای نیاز','items'=>$this->repository->proposals($needId),'needId'=>$needId]); }
    public function proposalStatus(string $id): void { $this->guardPost();$proposalId=$this->id($id);$needId=$this->postInt('need_id');$this->repository->updateStatus('need_proposals',$proposalId,$this->post('status',20));$this->redirect('/admin/needs/'.$needId.'/proposals','وضعیت پیشنهاد تغییر کرد.'); }
    public function leads(): void { $this->guard();$this->view('leads',['pageTitle'=>'لیدها','items'=>$this->repository->leads()]); }
    public function leadStatus(string $id): void { $this->guardPost();$this->repository->updateStatus('leads',$this->id($id),$this->post('status',20));$this->redirect('/admin/leads','وضعیت پیگیری ذخیره شد.'); }
    public function reviews(): void { $this->guard();$this->view('reviews',['pageTitle'=>'نظرات','items'=>$this->repository->reviews()]); }
    public function reviewStatus(string $id): void { $this->guardPost();$this->repository->updateStatus('reviews',$this->id($id),$this->post('status',20));$this->redirect('/admin/reviews','وضعیت نظر ذخیره شد.'); }
    public function tickets(): void { $this->guard();$this->view('tickets/index',['pageTitle'=>'تیکت‌ها','items'=>$this->repository->tickets()]); }
    public function ticket(string $id): void { $this->guard();$item=$this->repository->ticket($this->id($id));if(!$item)$this->notFound();$this->view('tickets/show',['pageTitle'=>'تیکت '.$item['ticket_code'],'item'=>$item]); }
    public function replyTicket(string $id): void { $this->guardPost();$ticketId=$this->id($id);$message=$this->post('message',5000);if($message==='')$this->redirect('/admin/tickets/'.$ticketId,'متن پاسخ خالی است.','error');$this->repository->replyTicket($ticketId,(int)$this->auth->user()['id'],$message);$this->redirect('/admin/tickets/'.$ticketId,'پاسخ ثبت شد.'); }
    public function ticketStatus(string $id): void { $this->guardPost();$ticketId=$this->id($id);$this->repository->updateStatus('tickets',$ticketId,$this->post('status',20));$this->redirect('/admin/tickets/'.$ticketId,'وضعیت تیکت تغییر کرد.'); }
    public function settings(): void { $this->guard();$items=[];foreach($this->repository->settings() as $item)$items[$item['setting_key']]=$item;$this->view('settings',['pageTitle'=>'تنظیمات','items'=>$items]); }
    public function saveSettings(): void { $this->guardPost();$values=[];foreach(['site_phone','home_manifesto','consultation_text','zarinpal_merchant_id','zarinpal_sandbox'] as $key)$values[$key]=$this->post($key,$key==='zarinpal_merchant_id'?100:5000);$this->repository->saveSettings($values);$this->redirect('/admin/settings','تنظیمات ذخیره شد.'); }

    private function productForm(?int $id): void
    {
        $item=$id===null?null:$this->repository->product($id);if($id!==null&&!$item)$this->notFound();$options=$this->repository->productOptions();
        $this->view('products/form',['pageTitle'=>$id===null?'محصول جدید':'ویرایش محصول','item'=>$item,'categories'=>$options['categories'],'sellers'=>$options['sellers'],'files'=>$id===null?[]:$this->repository->productFiles($id)]);
    }

    private function persistProduct(?int $id): void
    {
        $evaluation=$this->allowed('evaluation_level',['unverified','tested','audited'],'unverified');$status=$this->allowed('status',['draft','pending','published','rejected','archived'],'draft');$deployment=$this->allowed('deployment_type',['shared','vps','cloud','all'],'shared');
        $data=['seller_id'=>$this->postInt('seller_id'),'category_id'=>$this->postInt('category_id'),'title'=>$this->post('title',190),'slug'=>$this->post('slug',220),'short_description'=>$this->post('short_description',500),'description'=>$this->post('description',30000),'price_file'=>$this->postInt('price_file'),'price_install'=>$this->postInt('price_install'),'price_custom'=>$this->postInt('price_custom'),'evaluation_level'=>$evaluation,'status'=>$status,'deployment_type'=>$deployment,'featured'=>$this->post('featured',1)==='1'?1:0];
        if(!$data['seller_id']||!$data['category_id']||$data['title']===''||!preg_match('/^[a-z0-9-]+$/',$data['slug'])||$data['description']===''||$data['price_file']<0)$this->redirect($id?'/admin/products/'.$id.'/edit':'/admin/products/create','اطلاعات محصول کامل یا معتبر نیست.','error');
        $productId=$this->repository->saveProduct($data,$id);$this->redirect('/admin/products/'.$productId.'/edit','محصول ذخیره شد.');
    }

    private function view(string $view,array $data): void { extract($data,EXTR_SKIP);$flash=$_SESSION['_flash']??null;unset($_SESSION['_flash']);require dirname(__DIR__).'/views/admin/layouts/header.php';require dirname(__DIR__).'/views/admin/'.$view.'.php';require dirname(__DIR__).'/views/admin/layouts/footer.php'; }
    private function guard(): void { $this->auth->requireRole('admin'); }
    private function guardPost(): void { $this->guard();Csrf::requireValid($this->post('_csrf',128)); }
    private function post(string $key,int $max=100): string { $value=$_POST[$key]??'';return is_string($value)?mb_substr(trim($value),0,$max):''; }
    private function postInt(string $key): int { $value=filter_input(INPUT_POST,$key,FILTER_VALIDATE_INT);return $value===false||$value===null?0:max(0,$value); }
    private function allowed(string $key,array $values,string $default): string { $value=$this->post($key,30);return in_array($value,$values,true)?$value:$default; }
    private function id(string $id): int { if(!ctype_digit($id)||(int)$id<1)$this->notFound();return (int)$id; }
    private function randomName(): string { return bin2hex(random_bytes(24)); }
    private function redirect(string $path,string $message,string $type='success'): never { $_SESSION['_flash']=['message'=>$message,'type'=>$type];header('Location: '.base_url($path));exit; }
    private function notFound(): never { http_response_code(404);exit('رکورد موردنظر پیدا نشد.'); }
}
