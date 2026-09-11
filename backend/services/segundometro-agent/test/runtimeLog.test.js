const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('fs');
const os = require('os');
const path = require('path');

const { createRuntimeLog } = require('../lib/runtimeLog');

test('persiste evidencia y oculta secretos', () => {
  const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'segundometro-runtime-log-'));
  try {
    const file = path.join(dir, 'runtime.log');
    const log = createRuntimeLog(file);
    log.append('error', ['fallo SSH', { etapa: '07:40', token: 'no-debe-salir' }], {
      api_key: 'oculta',
      archivo: 'mega_rpt_20260811_07_31_33.csv.zip',
    });

    const rows = log.tail(10);
    assert.equal(rows.length, 1);
    const serialized = JSON.stringify(rows[0]);
    assert.match(serialized, /fallo SSH/);
    assert.match(serialized, /mega_rpt_20260811_07_31_33/);
    assert.doesNotMatch(serialized, /no-debe-salir|oculta/);
    assert.match(serialized, /REDACTED/);
  } finally {
    fs.rmSync(dir, { recursive: true, force: true });
  }
});
