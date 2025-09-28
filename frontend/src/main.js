import { createApi } from './api.js';
import { createState } from './state.js';
import { initFilterToolbar } from './components/filterToolbar.js';
import { initReportList } from './components/reportList.js';
import { createReportDetail } from './components/reportDetail.js';
import './main.css';

const initialStateNode = document.getElementById('app-initial-state');
const initialState = initialStateNode ? JSON.parse(initialStateNode.textContent) : { filters: {}, options: {}, legend: [] };

const api = createApi();
const state = createState(initialState);

const filterForm = document.querySelector('[data-component="filter-form"]');
const reportListContainer = document.querySelector('[data-component="report-list"]');
const reportDetailContainer = document.querySelector('[data-component="report-detail"]');

const applyFilterValues = initFilterToolbar(filterForm, state, {
  onSubmit: (filters) => loadReports(filters)
});
const teardownReportList = initReportList(reportListContainer, state, {
  onSelect: handleSelect
});
const reportDetail = createReportDetail(reportDetailContainer);

applyFilterValues(initialState.filters);

const resetButton = document.querySelector('[data-action="reset-filters"]');
if (resetButton) {
  resetButton.addEventListener('click', () => {
    state.updateFilters({ ...initialState.filters });
    applyFilterValues(initialState.filters);
    loadReports(initialState.filters);
  });
}

const optionsButton = document.querySelector('[data-action="open-options"]');
if (optionsButton) {
  optionsButton.addEventListener('click', () => {
    window.location.href = 'dmarcts-report-viewer-options.php';
  });
}

const layoutToggle = document.querySelector('[data-action="toggle-layout"]');
if (layoutToggle) {
  layoutToggle.addEventListener('click', () => {
    document.querySelector('.report-panels')?.classList.toggle('report-panels--stacked');
  });
}

async function loadReports(filters = state.getFilters()) {
  if (!reportListContainer) {
    return;
  }

  state.selectReport(null);
  reportDetail.showError('Select a report to view details.');
  reportListContainer.setAttribute('aria-busy', 'true');
  reportListContainer.classList.add('is-loading');
  try {
    const payload = await api.fetchReportList(filters);
    state.setReports(payload.reports, payload.summary);
    if (!payload.reports.length) {
      reportDetail.showError('No report selected. Choose different filters to view details.');
    }
  } catch (error) {
    reportDetail.showError(error.message);
  } finally {
    reportListContainer.classList.remove('is-loading');
    reportListContainer.removeAttribute('aria-busy');
  }
}

async function handleSelect(report) {
  state.selectReport(report);
  reportDetail.showLoading();
  try {
    const payload = await api.fetchReport(report.serial, state.getFilters(), state.getOptions());
    state.updateOptions({ hostLookup: payload.options?.hostLookup });
    reportDetail.render(payload);
  } catch (error) {
    reportDetail.showError(error.message);
  }
}

loadReports(initialState.filters);

window.addEventListener('beforeunload', () => {
  teardownReportList();
});
