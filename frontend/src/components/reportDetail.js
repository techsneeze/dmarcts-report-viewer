function renderPolicy(report) {
  const list = document.createElement('dl');
  list.className = 'policy-list';
  Object.entries(report.policy).forEach(([key, value]) => {
    const term = document.createElement('dt');
    term.textContent = key.toUpperCase();
    const definition = document.createElement('dd');
    definition.textContent = value;
    list.appendChild(term);
    list.appendChild(definition);
  });
  return list;
}

function renderRecords(records) {
  const table = document.createElement('table');
  table.className = 'table detail-table';
  table.innerHTML = `
    <thead>
      <tr>
        <th scope="col">IP</th>
        <th scope="col">Host</th>
        <th scope="col">Messages</th>
        <th scope="col">Disposition</th>
        <th scope="col">Reason</th>
        <th scope="col">DKIM</th>
        <th scope="col">SPF</th>
        <th scope="col">Alignment</th>
      </tr>
    </thead>
    <tbody></tbody>
  `;
  const body = table.querySelector('tbody');
  records.forEach((record) => {
    const row = document.createElement('tr');
    row.innerHTML = `
      <td>${record.ip}</td>
      <td>${record.hostname || '—'}</td>
      <td class="numeric">${record.messageCount.toLocaleString()}</td>
      <td>${record.disposition}</td>
      <td>${record.reason || '—'}</td>
      <td>${record.dkim.domain || '—'} (${record.dkim.result})</td>
      <td>${record.spf.domain || '—'} (${record.spf.result})</td>
      <td>${record.dmarc.result}</td>
    `;
    body.appendChild(row);
  });
  return table;
}

export function createReportDetail(container) {
  if (!container) {
    return {
      showLoading: () => {},
      render: () => {},
      showError: () => {}
    };
  }

  function clear() {
    container.innerHTML = '';
  }

  function showLoading() {
    clear();
    const loading = document.createElement('p');
    loading.className = 'loading-state';
    loading.textContent = 'Loading report details…';
    container.appendChild(loading);
  }

  function showError(message) {
    clear();
    const error = document.createElement('p');
    error.className = 'error-state';
    error.textContent = message;
    container.appendChild(error);
  }

  function render({ report, records }) {
    clear();
    const header = document.createElement('div');
    header.className = 'detail-header';
    header.innerHTML = `
      <h3>${report.description}</h3>
      <p>Period: ${report.startDate} → ${report.endDate}</p>
    `;
    const policy = renderPolicy(report);
    policy.setAttribute('aria-label', 'Policy overview');

    const summary = document.createElement('div');
    summary.className = 'detail-summary';
    summary.appendChild(policy);

    const controls = document.createElement('div');
    controls.className = 'detail-controls';
    const xmlButton = document.createElement('button');
    xmlButton.type = 'button';
    xmlButton.className = 'btn btn-secondary';
    xmlButton.textContent = 'Toggle raw XML';
    controls.appendChild(xmlButton);

    const xmlPanel = document.createElement('pre');
    xmlPanel.className = 'detail-xml';
    xmlPanel.hidden = true;
    xmlPanel.innerHTML = report.prettyXml || '';

    xmlButton.addEventListener('click', () => {
      xmlPanel.hidden = !xmlPanel.hidden;
      xmlButton.setAttribute('aria-expanded', String(!xmlPanel.hidden));
    });

    const recordsTable = renderRecords(records);

    container.appendChild(header);
    container.appendChild(summary);
    container.appendChild(controls);
    container.appendChild(recordsTable);
    container.appendChild(xmlPanel);
  }

  return {
    showLoading,
    showError,
    render
  };
}
