import assert from 'node:assert/strict';
import { test } from 'node:test';

import { serverUrl } from './serverUrl.ts';

test('serverUrl fills in what was not typed', () => {
  assert.equal(serverUrl(' 192.168.1.10 '), 'http://192.168.1.10:8806/api/v1');
  assert.equal(serverUrl('shop-pc.local:9000/'), 'http://shop-pc.local:9000/api/v1');
  assert.equal(serverUrl('http://192.168.1.10:8806/api/v1'), 'http://192.168.1.10:8806/api/v1');
  assert.equal(serverUrl('https://pos.example.com'), 'https://pos.example.com/api/v1');
  assert.throws(() => serverUrl('not an address'));
  assert.throws(() => serverUrl(''));
});
