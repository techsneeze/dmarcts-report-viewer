const JSON_HEADERS = {
  Accept: 'application/json'
};

function toQuery(params) {
  const search = new URLSearchParams();
  Object.entries(params).forEach(([key, value]) => {
    if (value !== undefined && value !== null && value !== '' && value !== 'all') {
      search.set(key, value);
    }
  });
  return search.toString();
}

async function handleResponse(response) {
  if (!response.ok) {
    const payload = await response.json().catch(() => ({}));
    throw new Error(payload.message || `Request failed with status ${response.status}`);
  }
  return response.json();
}

export function createApi(baseUrl = '') {
  return {
    async fetchReportList(filters) {
      const query = toQuery({
        d: filters.domain,
        o: filters.organisation,
        p: filters.period,
        dmarc: filters.dmarc,
        rptstat: filters.status
      });
      const url = `${baseUrl}dmarcts-report-viewer-report-list.php${query ? `?${query}` : ''}`;
      const response = await fetch(url, {
        headers: JSON_HEADERS
      });
      return handleResponse(response);
    },
    async fetchReport(serial, filters, options = {}) {
      const query = toQuery({
        report: serial,
        hostlookup: options.hostLookup,
        dmarc: filters.dmarc,
        p: filters.period
      });
      const url = `${baseUrl}dmarcts-report-viewer-report-data.php${query ? `?${query}` : ''}`;
      const response = await fetch(url, {
        headers: JSON_HEADERS
      });
      return handleResponse(response);
    }
  };
}
