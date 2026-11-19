(() => {
  const root = document.getElementById('field-builder');
  if (!root) return;
  const form = document.getElementById('form-editor');
  const output = document.getElementById('field_definitions');
  const types = ['text','textarea','email','phone','number','date','time','select','radio','checkboxes','checkbox','file','url','hidden','heading','description','divider','consent'];
  const fields = JSON.parse(document.getElementById('initial-schema').textContent);
  const sync = () => { output.value = JSON.stringify(fields); };
  function control(card, field, key, label, kind = 'text') {
    const box = document.createElement('div'); box.className = 'mb-2';
    const caption = document.createElement('label'); caption.className = 'form-label'; caption.textContent = label;
    const input = document.createElement(kind === 'textarea' ? 'textarea' : 'input');
    input.className = kind === 'checkbox' ? 'form-check-input ms-2' : 'form-control';
    if (kind !== 'textarea') input.type = kind;
    caption.htmlFor = input.id = `field-${fields.indexOf(field)}-${key}`;
    input.dataset.property = key;
    if (kind === 'checkbox') input.checked = !!field[key];
    else input.value = ['options','extensions'].includes(key) ? (field[key] || []).join(key === 'options' ? '\n' : ', ') : field[key] ?? '';
    input.addEventListener('input', () => {
      if (kind === 'checkbox') field[key] = input.checked;
      else if (['options','extensions'].includes(key)) { const list=input.value.split(key === 'options' ? /\r?\n/ : /,/).map(x=>x.trim()).filter(Boolean); if(list.length) field[key]=list; else delete field[key]; }
      else if (input.value === '') delete field[key];
      else field[key] = kind === 'number' ? Number(input.value) : input.value;
      sync(); preview(card.closest('.field-card') || card, field);
    });
    box.append(caption, input); card.append(box);
  }
  function preview(card, field) {
    const area = card.querySelector('[data-preview]'); area.replaceChildren();
    const title = document.createElement('strong'); title.textContent = field.label || 'Untitled field'; area.append(title);
    const node = document.createElement(field.type === 'textarea' ? 'textarea' : 'input');
    node.className='form-control mt-1'; node.disabled=true; node.placeholder=field.placeholder||'';
    if (field.type !== 'textarea') node.type=['email','number','date','time','url','file','checkbox'].includes(field.type)?field.type:'text';
    if (!['file','checkbox'].includes(field.type)) node.value=field.default||'';
    if (!['heading','description','divider'].includes(field.type)) area.append(node);
    if (['select','radio','checkboxes'].includes(field.type)) { const opts=document.createElement('p');opts.className='small text-muted';opts.textContent=(field.options||[]).join(' / ');area.append(opts); }
  }
  function render() {
    root.replaceChildren();
    fields.forEach((field, index) => {
      const card = document.createElement('section');card.className='border rounded p-3 mb-3 field-card';
      const heading=document.createElement('h3');heading.className='h6';heading.textContent=`Field ${index+1}`;card.append(heading);
      const actions=document.createElement('div');actions.className='d-flex gap-2 mb-3';
      for(const [text, action, disabled] of [
        ['Up',()=>{[fields[index-1],fields[index]]=[fields[index],fields[index-1]];render();},index===0],
        ['Down',()=>{[fields[index+1],fields[index]]=[fields[index],fields[index+1]];render();},index===fields.length-1],
        ['Remove',()=>{fields.splice(index,1);render();},false]]) {
        const button=document.createElement('button');button.type='button';button.className='btn btn-sm btn-outline-secondary';button.textContent=text;button.disabled=disabled;button.addEventListener('click',action);actions.append(button);
      }
      card.append(actions);
      const label=document.createElement('label');label.className='form-label';label.textContent='Field type';
      const select=document.createElement('select');select.className='form-select mb-2';label.htmlFor=select.id=`field-type-${index}`;
      types.forEach(type=>{const option=document.createElement('option');option.value=type;option.textContent=type;option.selected=field.type===type;select.append(option);});
      select.addEventListener('change',()=>{field.type=select.value;render();});card.append(label,select);
      const area=document.createElement('div');area.dataset.preview='';area.className='bg-light rounded p-2 mb-3';card.append(area);
      control(card,field,'key','Stable field key');control(card,field,'label','Field label');control(card,field,'required','Required','checkbox');
      control(card,field,'placeholder','Placeholder');control(card,field,'help','Help text');control(card,field,'default','Default value (checkbox groups: one option per line)','textarea');
      const details=document.createElement('details');const summary=document.createElement('summary');summary.textContent='Validation and conditional visibility';details.append(summary);card.append(details);
      const validation=document.createElement('div');validation.className='mt-3';details.append(validation);
      for(const [key,text] of [['min_length','Minimum text length'],['max_length','Maximum text length'],['min','Minimum number'],['max','Maximum number'],['max_kb','Maximum file KB (up to 10240)']]) control(validation,field,key,text,'number');
      control(validation,field,'options','Selection options (one per line)','textarea');control(validation,field,'extensions','File extensions (comma separated: pdf, txt, jpg, jpeg, png, webp, doc, docx)');control(validation,field,'message','Custom validation message');
      const conditionLabel=document.createElement('label');conditionLabel.className='form-label';conditionLabel.textContent='Show when earlier field equals';
      const condition=document.createElement('select');condition.className='form-select mb-2';conditionLabel.htmlFor=condition.id=`condition-key-${index}`;
      const none=document.createElement('option');none.value='';none.textContent='Always visible';condition.append(none);
      fields.slice(0,index).filter(x=>['select','radio','checkbox','consent','text','hidden'].includes(x.type)).forEach(x=>{const o=document.createElement('option');o.value=x.key;o.textContent=x.label+' ('+x.key+')';o.selected=field.condition?.key===x.key;condition.append(o);});
      const equals=document.createElement('input');equals.className='form-control mb-2';equals.placeholder='Exact value (checkbox: 1 or 0)';equals.value=field.condition?.value||'';equals.setAttribute('aria-label','Conditional comparison value');
      const update=()=>{if(condition.value) field.condition={key:condition.value,value:equals.value};else delete field.condition;sync();};condition.addEventListener('change',update);equals.addEventListener('input',update);validation.append(conditionLabel,condition,equals);
      root.append(card);preview(card,field);
    });sync();
  }
  document.getElementById('add-field').addEventListener('click',()=>{if(fields.length>=100)return;fields.push({key:'field_'+Math.random().toString(36).slice(2,12),type:'text',label:'New field',required:false});render();});
  form.addEventListener('submit',sync);render();
})();
