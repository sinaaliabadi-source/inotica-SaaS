document.querySelectorAll('[data-tabs]').forEach(function (tabs) {
  var buttons = tabs.querySelectorAll('[data-tab]');
  buttons.forEach(function (button) {
    button.addEventListener('click', function () {
      buttons.forEach(function (item) { item.classList.remove('active'); });
      tabs.querySelectorAll('.tab-panel').forEach(function (panel) { panel.classList.remove('active'); });
      button.classList.add('active');
      var panel = tabs.querySelector('#' + button.dataset.tab);
      if (panel) { panel.classList.add('active'); }
    });
  });
});

document.querySelectorAll('[data-step-form]').forEach(function (form) {
  var steps = form.querySelectorAll('[data-step]');
  var show = function (number) {
    steps.forEach(function (step) { step.hidden = step.dataset.step !== String(number); });
    form.querySelectorAll('[data-step-dot]').forEach(function (dot) { dot.classList.toggle('active', dot.dataset.stepDot === String(number)); });
  };
  form.querySelectorAll('[data-next]').forEach(function (button) { button.addEventListener('click', function () {
    var current = form.querySelector('[data-step]:not([hidden])');
    var fields = current ? current.querySelectorAll('input,textarea,select') : [];
    for (var i = 0; i < fields.length; i += 1) { if (!fields[i].reportValidity()) return; }
    show(button.dataset.next);
  }); });
  form.querySelectorAll('[data-back]').forEach(function (button) { button.addEventListener('click', function () { show(button.dataset.back); }); });
});
