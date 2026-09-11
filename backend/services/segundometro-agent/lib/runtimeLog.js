const fs = require('fs');
const path = require('path');

const MAX_LOG_BYTES = 4 * 1024 * 1024;
const MAX_ENTRY_CHARS = 12000;

function redactText(value) {
  return String(value || '')
    .replace(/(x-api-key\s*[:=]\s*)[^\s,;]+/gi, '$1[REDACTED]')
    .replace(/((?:password|passwd|secret|token|private[_-]?key)\s*[:=]\s*)[^\s,;]+/gi, '$1[REDACTED]')
    .replace(/-----BEGIN [^-]+PRIVATE KEY-----[\s\S]*?-----END [^-]+PRIVATE KEY-----/g, '[PRIVATE KEY REDACTED]');
}

function safeSerialize(value) {
  if (value instanceof Error) {
    return redactText(value.stack || value.message || String(value));
  }
  if (typeof value === 'string') return redactText(value);
  if (value == null || typeof value === 'number' || typeof value === 'boolean') return value;
  try {
    return JSON.parse(JSON.stringify(value, (key, current) => {
      if (/password|passwd|secret|token|private[_-]?key|api[_-]?key/i.test(String(key))) {
        return '[REDACTED]';
      }
      if (current instanceof Error) return current.stack || current.message || String(current);
      return current;
    }));
  } catch (_) {
    return redactText(String(value));
  }
}

function tailJsonLines(filePath, limit = 300) {
  const max = Math.max(1, Math.min(1000, Number(limit) || 300));
  if (!filePath || !fs.existsSync(filePath)) return [];
  try {
    const raw = fs.readFileSync(filePath, 'utf8');
    return raw
      .split(/\r?\n/)
      .filter(Boolean)
      .slice(-max)
      .map((line) => {
        try { return JSON.parse(line); } catch (_) { return { raw: redactText(line) }; }
      });
  } catch (error) {
    return [{ level: 'error', mensaje: 'No se pudo leer la bitacora: ' + error.message }];
  }
}

function createRuntimeLog(filePath) {
  const absolutePath = path.resolve(filePath);
  const startedAt = new Date().toISOString();
  let writing = false;

  function rotateIfNeeded() {
    if (!fs.existsSync(absolutePath) || fs.statSync(absolutePath).size < MAX_LOG_BYTES) return;
    const rotated = absolutePath + '.1';
    if (fs.existsSync(rotated)) fs.unlinkSync(rotated);
    fs.renameSync(absolutePath, rotated);
  }

  function append(level, args, extra = {}) {
    if (writing) return;
    writing = true;
    try {
      const dir = path.dirname(absolutePath);
      if (!fs.existsSync(dir)) fs.mkdirSync(dir, { recursive: true });
      rotateIfNeeded();
      const entry = {
        timestamp: new Date().toISOString(),
        level,
        pid: process.pid,
        args: (Array.isArray(args) ? args : [args]).map(safeSerialize),
        ...safeSerialize(extra),
      };
      let line = JSON.stringify(entry);
      if (line.length > MAX_ENTRY_CHARS) {
        line = JSON.stringify({
          timestamp: entry.timestamp,
          level,
          pid: process.pid,
          args: [line.slice(0, MAX_ENTRY_CHARS) + '...[TRUNCATED]'],
        });
      }
      fs.appendFileSync(absolutePath, line + '\n', 'utf8');
    } catch (_) {
      // Nunca tumbar el agente porque la bitacora no sea escribible.
    } finally {
      writing = false;
    }
  }

  function installConsoleCapture(targetConsole = console) {
    for (const level of ['log', 'warn', 'error']) {
      const original = targetConsole[level].bind(targetConsole);
      targetConsole[level] = (...args) => {
        append(level, args);
        original(...args);
      };
    }
    append('info', ['AGENT_RUNTIME_STARTED'], { started_at: startedAt });
  }

  return {
    path: absolutePath,
    startedAt,
    append,
    installConsoleCapture,
    tail: (limit) => {
      const rotated = tailJsonLines(absolutePath + '.1', limit);
      const current = tailJsonLines(absolutePath, limit);
      return rotated.concat(current).slice(-(Math.max(1, Math.min(1000, Number(limit) || 300))));
    },
  };
}

module.exports = { createRuntimeLog, tailJsonLines, redactText, sanitizeValue: safeSerialize };
