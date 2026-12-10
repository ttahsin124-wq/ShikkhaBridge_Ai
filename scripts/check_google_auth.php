<?php
// Self-check for the Google ID-token rules in GoogleAuth::claims(). Run: php scripts/check_google_auth.php
if (PHP_SAPI !== 'cli') { exit('Run this from the command line.'); }
require __DIR__ . '/../app/bootstrap.php';
$GLOBALS['__config']['google']['client_id'] = 'test-client';

$token = fn(array $c): string => 'x.' . rtrim(strtr(base64_encode(json_encode($c)), '+/', '-_'), '=') . '.sig';
$now = 1_800_000_000;
$good = ['iss' => 'https://accounts.google.com', 'aud' => 'test-client', 'exp' => $now + 60, 'email_verified' => true, 'email' => 'Rafi@Gmail.com', 'name' => 'Rafi Ahmed'];

$ok = GoogleAuth::claims($token($good), $now);
assert($ok === ['email' => 'rafi@gmail.com', 'name' => 'Rafi Ahmed'], 'valid token is accepted, email lower-cased');
assert(GoogleAuth::claims($token(['name' => ''] + $good), $now)['name'] === 'Rafi', 'missing name falls back to the email name');
assert(GoogleAuth::claims($token(['aud' => 'other-app'] + $good), $now) === null, 'token for another app is refused');
assert(GoogleAuth::claims($token(['iss' => 'https://evil.example'] + $good), $now) === null, 'wrong issuer is refused');
assert(GoogleAuth::claims($token(['exp' => $now - 1] + $good), $now) === null, 'expired token is refused');
assert(GoogleAuth::claims($token(['email_verified' => false] + $good), $now) === null, 'unverified email is refused');
assert(GoogleAuth::claims($token(['email_verified' => 'true'] + $good), $now) === null, 'only a real true counts as verified');
assert(GoogleAuth::claims('not-a-token', $now) === null, 'garbage is refused');
echo "Google sign-in checks passed\n";
