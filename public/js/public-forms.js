(() => {
  document.querySelectorAll('[data-dynamic-form]').forEach(form => {
    function value(key) {
      const wrapper=[...form.querySelectorAll('[data-field-key]')].find(x=>x.dataset.fieldKey===key);
      if(!wrapper || wrapper.hidden)return null;
      const radio=wrapper.querySelector('input[type=radio]');
      if(radio)return wrapper.querySelector('input[type=radio]:checked')?.value ?? '';
      const checkbox=wrapper.querySelector('input[type=checkbox]');
      if(checkbox)return checkbox.checked?'1':'0';
      return wrapper.querySelector('input,textarea,select')?.value ?? '';
    }
    function update() {
      form.querySelectorAll('[data-field-key]').forEach(wrapper => {
        const visible=!wrapper.dataset.conditionKey || value(wrapper.dataset.conditionKey)===wrapper.dataset.conditionValue;
        wrapper.hidden=!visible;
        wrapper.querySelectorAll('input,textarea,select').forEach(input=>{input.disabled=!visible || form.dataset.preview==='yes';});
      });
    }
    form.addEventListener('change',update);form.addEventListener('input',update);update();
  });
})();
