(function () {
  const typeSelect = document.getElementById('vf-type');
  const brandSelect = document.getElementById('vf-brand');
  const seriesSelect = document.getElementById('vf-series');
  const modelSelect = document.getElementById('vf-model');
  const engineSelect = document.getElementById('vf-engine');
  const stageSelect = document.getElementById('vf-stage');
  const detailsBox = document.getElementById('vf-details');
  const loading = document.getElementById('vf-loading');
  const errorBox = document.getElementById('vf-error');
  const summaryBox = document.getElementById('vf-summary');
  const engineDetailsLink = document.getElementById('vf-engine-details-link');
  const createLeadBtn = document.getElementById('vf-create-lead');
  const createVehicleBtn = document.getElementById('vf-create-vehicle');
  const createQuoteItemBtn = document.getElementById('vf-create-quote-item');

  if (!typeSelect) return;

  const resetSelect = (el, label) => {
    el.innerHTML = `<option value="">${label}</option>`;
  };

  const setLoading = (value) => {
    loading.style.display = value ? 'block' : 'none';
  };

  const setError = (message) => {
    if (!message) {
      errorBox.style.display = 'none';
      errorBox.textContent = '';
      return;
    }

    errorBox.style.display = 'block';
    errorBox.textContent = message;
  };

  const setSummary = (details) => {
    if (!summaryBox) return;
    if (!details || typeof details !== 'object') {
      summaryBox.style.display = 'none';
      summaryBox.innerHTML = '';
      return;
    }

    const brand = details.brand?.name || details.brand || '-';
    const model = details.model?.name || details.model || '-';
    const engine = details.engine?.name || details.engine || '-';
    const hp = details.stockHp ?? '-';
    const nm = details.stockNm ?? '-';

    summaryBox.style.display = 'block';
    summaryBox.innerHTML = `<strong>${brand} ${model}</strong> | Motor: ${engine} | Serie: ${hp} PS / ${nm} Nm`;
  };

  const fetchJson = async (url, options) => {
    setLoading(true);
    setError('');
    try {
      const response = await fetch(url, options || {});
      const data = await response.json();
      if (!response.ok || data.error) {
        throw new Error(data.message || 'API Fehler');
      }
      return data;
    } finally {
      setLoading(false);
    }
  };

  const populate = (el, items, labelKey = 'name') => {
    items.forEach((item) => {
      const option = document.createElement('option');
      option.value = item.id;
      option.textContent = item[labelKey] || item.name || item.id;
      option.dataset.raw = JSON.stringify(item);
      el.appendChild(option);
    });
  };

  const loadTypes = async () => {
    const data = await fetchJson('/api/vehicle-data/types');
    const items = data.data || [];
    populate(typeSelect, items);

    if (!Array.isArray(items) || items.length === 0) {
      setError('Keine Fahrzeugtypen gefunden. Bitte Pool-Key/Context-Key in den Vehicle-API Einstellungen prüfen (z.B. Pool-Key: complete).');
    }
  };

  typeSelect.addEventListener('change', async () => {
    resetSelect(brandSelect, 'Marke');
    resetSelect(seriesSelect, 'Baureihe');
    resetSelect(modelSelect, 'Modell');
    resetSelect(engineSelect, 'Motor');
    resetSelect(stageSelect, 'Stage');
    detailsBox.textContent = '';

    if (!typeSelect.value) return;

    try {
      const data = await fetchJson(`/api/vehicle-data/brands/${typeSelect.value}`);
      const items = data.data || [];
      populate(brandSelect, items);
      if (!Array.isArray(items) || items.length === 0) {
        setError('Keine Marken für diesen Fahrzeugtyp gefunden.');
      }
    } catch (e) {
      setError(e.message);
    }
  });

  brandSelect.addEventListener('change', async () => {
    resetSelect(seriesSelect, 'Baureihe');
    resetSelect(modelSelect, 'Modell');
    resetSelect(engineSelect, 'Motor');
    resetSelect(stageSelect, 'Stage');

    if (!brandSelect.value) return;

    try {
      const data = await fetchJson(`/api/vehicle-data/series/${brandSelect.value}`);
      const items = data.data || [];
      populate(seriesSelect, items);
      if (!Array.isArray(items) || items.length === 0) {
        setError('Keine Baureihen für diese Marke gefunden.');
      }
    } catch (e) {
      setError(e.message);
    }
  });

  seriesSelect.addEventListener('change', async () => {
    resetSelect(modelSelect, 'Modell');
    resetSelect(engineSelect, 'Motor');
    resetSelect(stageSelect, 'Stage');

    if (!seriesSelect.value) return;

    try {
      const data = await fetchJson(`/api/vehicle-data/models/${seriesSelect.value}`);
      const items = data.data || [];
      populate(modelSelect, items);
      if (!Array.isArray(items) || items.length === 0) {
        setError('Keine Modelle für diese Baureihe gefunden.');
      }
    } catch (e) {
      setError(e.message);
    }
  });

  modelSelect.addEventListener('change', async () => {
    resetSelect(engineSelect, 'Motor');
    resetSelect(stageSelect, 'Stage');

    if (!modelSelect.value) return;

    try {
      const data = await fetchJson(`/api/vehicle-data/engines/${modelSelect.value}`);
      const items = data.data || [];
      populate(engineSelect, items);
      if (!Array.isArray(items) || items.length === 0) {
        setError('Keine Motoren für dieses Modell gefunden.');
      }
    } catch (e) {
      setError(e.message);
    }
  });

  engineSelect.addEventListener('change', async () => {
    resetSelect(stageSelect, 'Stage');
    detailsBox.textContent = '';

    if (!engineSelect.value) return;

    try {
      const data = await fetchJson(`/api/vehicle-data/engine-details/${engineSelect.value}`);
      const details = data.data || {};
      const stages = Array.isArray(details.stages) ? details.stages : [];
      populate(stageSelect, stages, 'name');
      if (stages.length === 0) {
        setError('Keine Stages für diesen Motor gefunden.');
      }
      detailsBox.textContent = JSON.stringify(details, null, 2);
      setSummary(details);

      if (engineDetailsLink) {
        engineDetailsLink.href = `/app?routeName=tenant_admin__vehicle_data_engine_details&engineId=${encodeURIComponent(engineSelect.value)}`;
      }
    } catch (e) {
      setError(e.message);
    }
  });

  const softAction = (type) => {
    const payload = {
      type,
      typeId: typeSelect.value || null,
      brandId: brandSelect.value || null,
      seriesId: seriesSelect.value || null,
      modelId: modelSelect.value || null,
      engineId: engineSelect.value || null,
      stageId: stageSelect.value || null,
    };
    navigator.clipboard?.writeText(JSON.stringify(payload, null, 2));
    setError(`Vorbereitung gespeichert (in Zwischenablage kopiert): ${type}`);
  };

  createLeadBtn?.addEventListener('click', () => softAction('lead_from_api'));
  createVehicleBtn?.addEventListener('click', () => softAction('vehicle_from_api'));
  createQuoteItemBtn?.addEventListener('click', () => softAction('quote_item_from_stage'));

  const track = async (eventName) => {
    try {
      await fetchJson('/api/vehicle-data/track', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
          event: eventName,
          engineId: engineSelect.value || null,
          stageId: stageSelect.value || null,
          templateVariant: 'crm',
          meta: {source: 'tuningflow-crm'}
        })
      });
    } catch (e) {
      setError(e.message);
    }
  };

  document.getElementById('vf-track-engine')?.addEventListener('click', () => track('engine_selected'));
  document.getElementById('vf-track-stage')?.addEventListener('click', () => track('stage_selected'));

  loadTypes().catch((e) => setError(e.message));
})();
