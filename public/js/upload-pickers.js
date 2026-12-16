(() => {
  const normalize = value => value.trim().toLocaleLowerCase('vi');

  function picker(key, onChange) {
    const root = document.getElementById(key + '-picker');
    const input = root.querySelector('[role="combobox"]');
    const menu = root.querySelector('[role="listbox"]');
    const value = root.querySelector('[name="' + key + '_name"]');
    const custom = root.querySelector('[name="' + key + '_custom"]');
    const back = root.querySelector('button');
    const label = root.dataset.label;
    let items = [], visible = [], active = -1;

    function close() {
      menu.classList.remove('show');
      if (input.getAttribute('role') === 'combobox') input.setAttribute('aria-expanded', 'false');
      input.removeAttribute('aria-activedescendant');
      active = -1;
    }

    function open() {
      if (input.disabled || custom.value === '1') return;
      const query = input.value === value.value ? '' : normalize(input.value);
      visible = items.filter(item => normalize((item.code || '') + ' ' + item.name).includes(query));
      visible.push(null);
      menu.replaceChildren(...visible.map((item, i) => {
        const option = document.createElement('div');
        option.className = 'dropdown-item text-wrap';
        option.id = key + '-option-' + i;
        option.setAttribute('role', 'option');
        option.setAttribute('aria-selected', String(!!item && item.name === value.value));
        option.textContent = item ? [item.code, item.name].filter(Boolean).join(' · ') : 'Khác – nhập tên ' + label;
        option.addEventListener('mousedown', event => event.preventDefault());
        option.addEventListener('click', () => choose(i));
        return option;
      }));
      active = -1;
      input.removeAttribute('aria-activedescendant');
      menu.classList.add('show');
      input.setAttribute('aria-expanded', 'true');
    }

    function reset(options, name = '', manual = false, allowBack = true) {
      close();
      items = options;
      custom.value = manual ? '1' : '0';
      input.value = value.value = name;
      input.disabled = false;
      input.maxLength = 191;
      input.placeholder = (manual ? 'Nhập tên ' : 'Tìm ') + label;
      input.classList.toggle('form-select', !manual);
      input.classList.toggle('form-control', manual);
      input.setAttribute('role', manual ? 'textbox' : 'combobox');
      if (manual) {
        input.removeAttribute('aria-expanded');
        input.removeAttribute('aria-autocomplete');
        input.removeAttribute('aria-controls');
      } else {
        input.setAttribute('aria-expanded', 'false');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-controls', menu.id);
      }
      back.hidden = !manual || !allowBack;
      input.setCustomValidity('');
    }

    function choose(i) {
      const item = visible[i];
      const changed = !item || item.name !== value.value;
      const name = item ? item.name : (value.value ? '' : input.value.trim());
      reset(items, name, !item);
      input.focus();
      close();
      if (changed) onChange(item, !item);
    }

    back.addEventListener('click', () => {
      reset(items);
      onChange(null, false);
      input.focus();
      open();
    });
    input.addEventListener('focus', open);
    input.addEventListener('click', open);
    input.addEventListener('blur', close);
    input.addEventListener('input', () => {
      if (custom.value === '1') {
        value.value = input.value;
        return;
      }
      if (value.value) onChange(null, false);
      value.value = '';
      input.setCustomValidity('Hãy chọn một mục trong danh sách hoặc chọn Khác.');
      open();
    });
    input.addEventListener('keydown', event => {
      if (event.isComposing || custom.value === '1') return;
      if (event.key === 'Escape') { close(); return; }
      if (event.key === 'Enter' && menu.classList.contains('show')) {
        event.preventDefault();
        if (active >= 0) choose(active);
        return;
      }
      if (!['ArrowDown', 'ArrowUp'].includes(event.key)) return;
      event.preventDefault();
      if (!menu.classList.contains('show')) open();
      const step = event.key === 'ArrowDown' ? 1 : -1;
      active = active < 0 ? (step === 1 ? 0 : visible.length - 1) : (active + step + visible.length) % visible.length;
      Array.from(menu.children).forEach((option, i) => option.classList.toggle('active', i === active));
      input.setAttribute('aria-activedescendant', menu.children[active].id);
      menu.children[active].scrollIntoView({ block: 'nearest' });
    });
    return { input, value, custom, reset };
  }

  const status = document.getElementById('course-status');
  const course = picker('course', () => {});
  let request;
  async function changeSchool(school, manualSchool, savedName = '', manualCourse = false) {
    request?.abort();
    status.textContent = '';
    course.reset([], manualSchool || manualCourse ? savedName : '', manualSchool || manualCourse, !manualSchool);
    if (manualSchool) return;
    course.input.disabled = true;
    if (!school) return;
    status.textContent = 'Đang tải học phần…';
    const current = new AbortController();
    request = current;
    try {
      const response = await fetch(school.url, { headers: { Accept: 'application/json' }, signal: current.signal });
      if (!response.ok) throw new Error();
      const items = await response.json();
      if (current.signal.aborted) return;
      status.textContent = '';
      course.reset(items, manualCourse ? course.value.value : (items.find(item => item.name === savedName)?.name || ''), manualCourse);
    } catch {
      if (current.signal.aborted) return;
      status.textContent = '';
      showMessage('Chưa tải được danh sách học phần. Hãy chọn lại trường để thử lại.');
      course.reset([], manualCourse ? course.value.value : '', manualCourse);
    }
  }

  const school = picker('university', changeSchool);
  const manual = school.custom.value === '1';
  const selected = window.uploadSchools.find(item => item.name === school.value.value);
  school.reset(window.uploadSchools, manual || selected ? school.value.value : '', manual);
  changeSchool(selected, manual, course.value.value, course.custom.value === '1');
})();
