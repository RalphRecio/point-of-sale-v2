import assert from 'node:assert/strict';
import { createHash } from 'node:crypto';
import { test } from 'node:test';

import { sha256 } from './sha256.ts';

test('sha256 matches the real one, across block boundaries', () => {
  for (const text of ['', 'abc', 'a1b2c3d4e5f6' + '1234', 'x'.repeat(55), 'x'.repeat(56), 'x'.repeat(64), 'ñ₱'.repeat(100)]) {
    assert.equal(sha256(text), createHash('sha256').update(text).digest('hex'));
  }
});
