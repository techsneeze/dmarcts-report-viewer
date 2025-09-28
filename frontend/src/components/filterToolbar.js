function setSelectValue(select, value) {
  if (!select) return;
  const option = Array.from(select.options).find((item) => item.value === value);
  if (option) {
    select.value = value;
  }
}

export function initFilterToolbar(form, state, { onSubmit }) {
  if (!form) {
    return () => {};
  }

  const selectDomain = form.querySelector('#filter-domain');
  const selectOrg = form.querySelector('#filter-organisation');
  const selectPeriod = form.querySelector('#filter-period');
  const selectDmarc = form.querySelector('#filter-dmarc');
  const selectStatus = form.querySelector('#filter-status');

  const filters = state.getFilters();
  setSelectValue(selectDomain, filters.domain);
  setSelectValue(selectOrg, filters.organisation);
  setSelectValue(selectPeriod, filters.period);
  setSelectValue(selectDmarc, filters.dmarc);
  setSelectValue(selectStatus, filters.status);

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    const nextFilters = {
      domain: selectDomain?.value || 'all',
      organisation: selectOrg?.value || 'all',
      period: selectPeriod?.value || 'all',
      dmarc: selectDmarc?.value || 'all',
      status: selectStatus?.value || 'all'
    };
    state.updateFilters(nextFilters);
    onSubmit(nextFilters);
  });

  return (values) => {
    const next = values || state.getFilters();
    setSelectValue(selectDomain, next.domain);
    setSelectValue(selectOrg, next.organisation);
    setSelectValue(selectPeriod, next.period);
    setSelectValue(selectDmarc, next.dmarc);
    setSelectValue(selectStatus, next.status);
  };
}
