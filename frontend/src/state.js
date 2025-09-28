export function createState(initial) {
  let filters = { ...initial.filters };
  let options = { ...initial.options };
  let reports = [];
  let summary = { count: 0, messages: 0 };
  let selectedReport = null;
  const listeners = new Set();

  function notify(change) {
    listeners.forEach((listener) => listener(change));
  }

  return {
    getFilters() {
      return { ...filters };
    },
    updateFilters(next) {
      filters = { ...filters, ...next };
      notify({ type: 'filters', value: { ...filters } });
    },
    getOptions() {
      return { ...options };
    },
    updateOptions(next) {
      options = { ...options, ...next };
      notify({ type: 'options', value: { ...options } });
    },
    setReports(list, meta) {
      reports = Array.isArray(list) ? list : [];
      summary = meta || summary;
      notify({ type: 'reports', value: { reports, summary } });
    },
    getReports() {
      return { reports: [...reports], summary: { ...summary } };
    },
    selectReport(report) {
      selectedReport = report;
      notify({ type: 'selection', value: report });
    },
    getSelection() {
      return selectedReport;
    },
    subscribe(listener) {
      listeners.add(listener);
      return () => listeners.delete(listener);
    }
  };
}
