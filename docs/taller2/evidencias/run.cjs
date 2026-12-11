const { chromium } = require('playwright');
const { execSync } = require('child_process');
const BASE = process.env.BASE || 'http://127.0.0.1:8010';
const DB = process.env.DBN || 'clinica_pediatra';
const ONLY = process.env.ONLY || 'CP01,CP02,CP03,CP04,CP05';
const PFX = process.env.PFX || '';
const sql = q => execSync(`PGPASSWORD=clinica_dev psql -h 127.0.0.1 -U clinica -d ${DB} -tAc "${q}"`).toString().trim();
const log = {};
let browser;
async function as(user) {
  const ctx = await browser.newContext({ viewport: { width: 1280, height: 800 }, locale: 'es-PE' });
  const p = await ctx.newPage(); p._user = user; p.on('dialog', d => d.accept());
  await p.goto(BASE + '/login');
  await p.fill('input[name=email]', user); await p.fill('input[name=password]', 'Clinica2026!');
  await Promise.all([p.waitForURL(u => !u.toString().includes('/login')), p.click('button[type=submit]')]);
  return p;
}
async function banner(p, n) { await p.evaluate(([n, u]) => { document.getElementById('ev-banner')?.remove(); const d = document.createElement('div'); d.id = 'ev-banner'; d.style.cssText = 'position:fixed;right:12px;bottom:12px;z-index:99999;background:#0f172a;color:#fff;font:12px/1.4 monospace;padding:6px 10px;border-radius:6px;opacity:.92'; d.textContent = `Evidencia ${n} · ${u} · ${location.href.replace(/^https?:\/\/[^/]+/, '')} · ${new Date().toLocaleString('es-PE', { timeZone: 'America/Lima' })}`; document.body.appendChild(d); }, [n.replace(/^v110_/, 'v1.1.0 ').replace(/_(\d)_.*/, '-$1').replace('CP0', 'CP-0'), p._user]); }
const shot = async (p, n, opt = {}) => { await banner(p, n); return p.screenshot({ path: `ev/${PFX}${n}.png`, fullPage: !!opt.full, ...(opt.clip ? { clip: opt.clip } : {}) }); };
const txt = (p, s) => p.locator(s).first().innerText().catch(() => '');
async function el(p, sel, n) { await p.evaluate(() => document.getElementById('ev-banner')?.remove()); const l = p.locator(sel).first(); await l.scrollIntoViewIfNeeded(); await l.screenshot({ path: `ev/${PFX}${n}.png` }); }

(async () => {
  browser = await chromium.launch();
  const hoy = new Date().toLocaleDateString('en-CA', { timeZone: 'America/Lima' });

  if (ONLY.includes('CP01')) {
    const p = await as('enfermeria@clinica.test');
    await p.goto(BASE + '/pacientes/8?tab=crecimiento');
    await shot(p, 'CP01_1_antes');
    const f = p.locator('form[action$="/mediciones"]');
    await f.locator('[name=fecha]').fill(hoy);
    await f.locator('[name=peso_kg]').fill('7.20');
    await f.locator('[name=talla_cm]').fill('70.0');
    await f.locator('[name=perimetro_cefalico_cm]').fill('43.0');
    await shot(p, 'CP01_2_datos');
    await Promise.all([p.waitForLoadState('networkidle'), f.locator('button').click()]);
    await p.waitForTimeout(500);
    await p.evaluate(() => { const r = [...document.querySelectorAll('table tbody tr')].find(t => t.innerText.includes('7.2 kg') || t.innerText.includes('7.20 kg')); if (r) { r.style.outline = '3px solid #f59e0b'; r.style.background = '#fffbeb'; r.scrollIntoView({ block: 'center' }); } });
    await shot(p, 'CP01_3_resultado', { full: true });
    await p.setViewportSize({ width: 1600, height: 900 }); await el(p, '.card:has(table)', 'CP01_4_tabla');
    log.CP01 = { flash: await txt(p, '.alert-success, .alert-error'), fila: await p.evaluate(() => [...document.querySelectorAll('table tbody tr')].map(t => t.innerText).find(t => t.includes('7.2'))), db: sql("select fecha,peso_kg,talla_cm,perimetro_cefalico_cm,z_peso_edad,p_peso_edad,z_talla_edad,z_pc_edad,alertas from anthropometric_measurements where patient_id=8 order by id desc limit 1") };
    await p.context().close();
  }

  if (ONLY.includes('CP02')) {
    const p = await as('medico@clinica.test');
    await p.goto(BASE + '/consultas/nueva?patient_id=8');
    await p.selectOption('[name=servicio]', 'general');
    await p.fill('[name=motivo_consulta]', 'Fiebre de 38,5 °C y otalgia derecha de 2 días de evolución');
    const v = await p.locator('[name="diagnosticos[0]"] option', { hasText: 'H66.9' }).getAttribute('value');
    await p.selectOption('[name="diagnosticos[0]"]', v);
    await p.fill('[name=temperatura]', '38.5');
    await p.evaluate(() => document.querySelectorAll('form[action$="/consultas"] [required]').forEach(e => { if (!e.value && e.tagName !== 'SELECT') e.value = 'Sin alteraciones'; }));
    await p.fill('[name=enfermedad_actual]', 'Inicio hace 48 h con fiebre, irritabilidad y tracción del pabellón auricular derecho.');
    await shot(p, 'CP02_0_consulta', { full: true });
    await Promise.all([p.waitForURL(/consultas\/\d+$/), p.locator('form[action$="/consultas"] button.btn-primary').last().click()]);
    log.CP02 = { consulta: p.url() };
    const form = p.locator('form[action*="/recetas"]').first();
    await form.scrollIntoViewIfNeeded();
    await form.locator('#r_peso').fill('8.69'); await form.locator('#r_talla').fill('76');
    await form.locator('[aria-label=Medicamento]').selectOption('1');
    await form.locator('[aria-label="Dosis indicada"]').fill('150');
    await form.locator('[aria-label=Frecuencia]').selectOption('8');
    await form.locator('[aria-label="Duración en días"]').fill('7');
    await form.locator('button', { hasText: 'Calcular dosis' }).click();
    await p.waitForSelector('text=EXCEDE', { timeout: 8000 }).catch(() => {});
    await p.waitForTimeout(300);
    await el(p, '.card:has(form[action*="/recetas"])', 'CP02_1_alerta');
    log.CP02.alerta = await txt(p, '.card:has(form[action*="/recetas"]) .text-red-700');
    await Promise.all([p.waitForLoadState('networkidle'), form.locator('button', { hasText: 'Emitir receta' }).click()]);
    await p.waitForTimeout(500);
    await shot(p, 'CP02_2_bloqueo');
    log.CP02.bloqueo = await txt(p, '.alert-error');
    log.CP02.recetasTrasBloqueo = sql("select count(*) from prescriptions p join prescription_items i on i.prescription_id=p.id where i.medication_id=1 and p.created_at > now() - interval '5 minutes'");
    const f2 = p.locator('form[action*="/recetas"]').first();
    await f2.locator('#r_peso').fill('8.69'); await f2.locator('#r_talla').fill('76');
    await f2.locator('[aria-label=Medicamento]').selectOption('1');
    await f2.locator('[aria-label="Dosis indicada"]').fill('80');
    await f2.locator('[aria-label=Frecuencia]').selectOption('8');
    await f2.locator('[aria-label="Duración en días"]').fill('7');
    await f2.locator('[aria-label=Indicaciones]').fill('Después de las comidas');
    await f2.locator('button', { hasText: 'Calcular dosis' }).click();
    await p.waitForSelector('text=Dosis diaria', { timeout: 8000 }).catch(() => {});
    await p.waitForTimeout(300);
    await el(p, '.card:has(form[action*="/recetas"])', 'CP02_3_dosis_correcta');
    log.CP02.calcCorrecto = await txt(p, '.card:has(form[action*="/recetas"]) .text-emerald-700');
    await Promise.all([p.waitForLoadState('networkidle'), f2.locator('button', { hasText: 'Emitir receta' }).click()]);
    await p.waitForTimeout(500);
    await shot(p, 'CP02_4_emitida');
    log.CP02.emitida = await txt(p, '.alert-success');
    log.CP02.db = sql("select p.id,p.codigo,p.estado,i.dosis_indicada,i.alerta_dosis from prescriptions p join prescription_items i on i.prescription_id=p.id where i.medication_id=1 order by p.id desc limit 1");
    await p.context().close();
  }

  if (ONLY.includes('CP03')) {
    const p = await as('farmacia@clinica.test');
    const rid = sql("select p.id from prescriptions p join prescription_items i on i.prescription_id=p.id where i.medication_id=1 and p.estado='emitida' order by p.id desc limit 1");
    const venc = sql("select id from lots where numero_lote='L24-VENC01'");
    await p.goto(BASE + '/farmacia/medicamentos/1');
    await shot(p, 'CP03_1_lotes_amoxicilina', { full: true });
    await p.goto(BASE + '/farmacia/dispensaciones/receta/' + rid);
    await shot(p, 'CP03_2_dispensacion', { full: true });
    const opts = await p.locator('[name="lineas[0][lot_id]"] option').allInnerTexts();
    log.CP03 = { receta: rid, opciones: opts };
    // Intento forzado: inyectar el lote vencido en el formulario
    await p.evaluate(id => { const s = document.querySelector('[name="lineas[0][lot_id]"]'); const o = document.createElement('option'); o.value = id; o.text = 'L24-VENC01 (inyectado)'; s.add(o); s.value = id; }, venc);
    await Promise.all([p.waitForLoadState('networkidle'), p.locator('button', { hasText: 'Registrar dispensación' }).click()]);
    await p.waitForTimeout(500);
    await shot(p, 'CP03_3_lote_vencido_rechazado');
    log.CP03.forzado = await txt(p, '.alert-error');
    log.CP03.stockVencido = sql("select cantidad_actual from lots where numero_lote='L24-VENC01'");
    await p.goto(BASE + '/farmacia/dispensaciones/receta/' + rid);
    await Promise.all([p.waitForLoadState('networkidle'), p.locator('button', { hasText: 'Registrar dispensación' }).click()]);
    await p.waitForTimeout(500);
    await shot(p, 'CP03_4_dispensada', { full: true });
    log.CP03.ok = await txt(p, '.alert-success');
    log.CP03.db = sql("select l.numero_lote, d.cantidad from dispensation_items d join lots l on l.id=d.lot_id order by d.id desc limit 1");
    await p.context().close();
  }

  if (ONLY.includes('CP04')) {
    const r = {};
    let p = await as('farmacia@clinica.test');
    r.farm_ficha = (await p.goto(BASE + '/pacientes/8/ficha')).status();
    await shot(p, 'CP04_1_farmaceutico_ficha');
    r.farm_put = await p.evaluate(async b => { const t = document.querySelector('meta[name=csrf-token]')?.content; const res = await fetch(b + '/pacientes/8/ficha', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'Accept': 'text/html' }, body: '_method=PUT&_token=' + encodeURIComponent(t || '') + '&antecedentes_prenatales=modificado' }); return res.status; }, BASE);
    await p.goto(BASE + '/panel'); await shot(p, 'CP04_2_menu_farmaceutico');
    await p.context().close();
    p = await as('medico@clinica.test');
    r.med_lote = (await p.goto(BASE + '/farmacia/lotes/ingresar')).status();
    await shot(p, 'CP04_3_medico_inventario');
    r.med_ficha = (await p.goto(BASE + '/pacientes/8/ficha')).status();
    await p.context().close();
    p = await as('facturacion@clinica.test');
    r.fact_consulta = (await p.goto(BASE + '/consultas/nueva?patient_id=8')).status();
    await shot(p, 'CP04_4_facturacion_consulta');
    r.fact_cuentas = (await p.goto(BASE + '/cuentas')).status();
    await shot(p, 'CP04_5_facturacion_cuentas');
    await p.context().close();
    log.CP04 = r;
  }

  if (ONLY.includes('CP05')) {
    const p = await as('farmacia@clinica.test');
    const T0 = +sql("select coalesce(sum(cantidad_actual),0) from lots where estado in ('activo','cuarentena') and cantidad_actual>0");
    const q = (100 - T0 % 100) % 100;
    log.CP05 = { T0, ajuste: q };
    if (q > 0) {
      await p.goto(BASE + '/farmacia/lotes/ingresar');
      await p.selectOption('[name=medication_id]', '2');
      await p.fill('[name=numero_lote]', 'L26-T2-' + Date.now().toString().slice(-4));
      await p.fill('[name=fecha_vencimiento]', '2028-06-30');
      await p.fill('[name=cantidad]', String(q));
      await p.fill('[name=costo_unitario]', '4.50');
      for (const [n, v] of [['almacen', 'Almacén central'], ['ubicacion', 'Estante B-1'], ['proveedor', 'Droguería Demo SAC'], ['documento', 'GR-001-T2']]) { if (await p.locator(`[name=${n}]`).count()) await p.fill(`[name=${n}]`, v); }
      await Promise.all([p.waitForLoadState('networkidle'), p.locator('form[action$="/farmacia/lotes"] button.btn-primary').click()]);
    }
    await p.goto(BASE + '/farmacia/conciliaciones');
    await Promise.all([p.waitForURL(/conciliaciones\/\d+/), p.locator('button', { hasText: 'Iniciar nueva conciliación' }).click()]);
    const T = +(await p.locator('.stat-value').first().innerText());
    const dif = T / 100;
    const inputs = p.locator('input[name^="fisico["]');
    const n = await inputs.count();
    const rows = p.locator('table tbody tr');
    let maxI = 0, maxV = -1; const teo = [];
    for (let i = 0; i < n; i++) { const v = +(await rows.nth(i).locator('td').nth(3).innerText()); teo.push(v); if (v > maxV) { maxV = v; maxI = i; } }
    for (let i = 0; i < n; i++) await inputs.nth(i).fill(String(i === maxI ? teo[i] - dif : teo[i]));
    log.CP05.T = T; log.CP05.diferencia = -dif; log.CP05.lotes = n; log.CP05.itemAjustado = await rows.nth(maxI).innerText();
    await Promise.all([p.waitForLoadState('networkidle'), p.locator('button', { hasText: 'Cerrar conciliación' }).click()]);
    await p.waitForTimeout(500);
    await shot(p, 'CP05_1_resultado');
    await el(p, '.grid:has(.stat)', 'CP05_2_indicador');
    log.CP05.flash = await txt(p, '.alert-success, .alert-error');
    log.CP05.stats = await txt(p, '.grid:has(.stat)');
    log.CP05.colorClase = await p.locator('.stat-value').nth(2).getAttribute('class');
    await p.goto(BASE + '/farmacia/conciliaciones');
    await shot(p, 'CP05_3_listado');
    log.CP05.badge = await p.locator('table tbody tr').first().locator('span').first().getAttribute('class');
    await p.context().close();
  }
  console.log(JSON.stringify(log, null, 2));
  await browser.close();
})().catch(e => { console.error(e); console.log(JSON.stringify(log, null, 2)); process.exit(1); });
