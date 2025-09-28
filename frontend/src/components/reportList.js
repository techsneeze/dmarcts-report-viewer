function createTable() {
  const table = document.createElement('table');
  table.className = 'table report-table';
  table.innerHTML = `
    <thead>
      <tr>
        <th scope="col">Status</th>
        <th scope="col">Domain</th>
        <th scope="col">Reporter</th>
        <th scope="col">Start</th>
        <th scope="col">End</th>
        <th scope="col">Messages</th>
      </tr>
    </thead>
    <tbody></tbody>
    <tfoot>
      <tr>
        <td colspan="5">Total messages</td>
        <td class="numeric" data-summary="messages">0</td>
      </tr>
    </tfoot>
  `;
  return table;
}

function renderEmpty(container, message) {
  container.innerHTML = '';
  const empty = document.createElement('p');
  empty.className = 'empty-state';
  empty.textContent = message;
  container.appendChild(empty);
}

function createStatusBadge(report) {
  const badge = document.createElement('span');
  badge.className = `status-badge status-badge--${report.dmarc.color || 'neutral'}`;
  badge.setAttribute('data-status', report.dmarc.result);
  badge.setAttribute('aria-label', `${report.dmarc.result} – ${report.status.result}`);
  badge.textContent = report.status.result.charAt(0);
  return badge;
}

export function initReportList(container, state, { onSelect }) {
  if (!container) {
    return () => {};
  }

  const table = createTable();
  container.innerHTML = '';
  container.appendChild(table);
  const body = table.querySelector('tbody');
  const summaryCell = table.querySelector('[data-summary="messages"]');

  function renderReports({ reports, summary }) {
    body.innerHTML = '';
    if (!reports.length) {
      renderEmpty(container, 'No reports match the current filters. Try broadening your search.');
      return;
    }
    container.innerHTML = '';
    container.appendChild(table);

    reports.forEach((report) => {
      const row = document.createElement('tr');
      row.dataset.serial = String(report.serial);
      row.tabIndex = 0;
      const isSelected = state.getSelection()?.serial === report.serial;
      row.setAttribute('aria-selected', String(isSelected));
      row.classList.toggle('is-selected', isSelected);
      row.innerHTML = `
        <td class="status-cell"></td>
        <td>${report.domain}</td>
        <td>${report.organisation}</td>
        <td class="numeric">${report.startDate}</td>
        <td class="numeric">${report.endDate}</td>
        <td class="numeric">${report.messageCount.toLocaleString()}</td>
      `;
      const statusCell = row.querySelector('.status-cell');
      statusCell?.appendChild(createStatusBadge(report));

      row.addEventListener('click', () => {
        onSelect(report);
      });
      row.addEventListener('keypress', (event) => {
        if (event.key === 'Enter' || event.key === ' ') {
          event.preventDefault();
          onSelect(report);
        }
      });
      body.appendChild(row);
    });

    summaryCell.textContent = summary.messages.toLocaleString();
  }

  const unsubscribe = state.subscribe((change) => {
    if (change.type === 'reports') {
      renderReports(change.value);
    }
    if (change.type === 'selection') {
      const selectedSerial = change.value?.serial;
      body.querySelectorAll('tr').forEach((row) => {
        const isSelected = row.dataset.serial === String(selectedSerial);
        row.classList.toggle('is-selected', isSelected);
        row.setAttribute('aria-selected', String(isSelected));
      });
    }
  });

  return () => {
    unsubscribe();
  };
}
