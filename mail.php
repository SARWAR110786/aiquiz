<?php
/*
 * Sends one student's quiz result email, with the class slides attached.
 * n8n calls this right after a student submits their last answer:  mail.php?id=<attemptId>
 * The email content comes from the n8n engine, which hands it out only once per student,
 * so calling this again (or guessing ids) can never send a second email.
 */
header('Content-Type: application/json');
header('Cache-Control: no-store');

const N8N_MAIL  = 'https://n8n101.socioglory.online/webhook/skilltek-quiz-mail?id=';
const FROM      = 'results@theskilltek.com';
const FROM_NAME = 'SkillTek';
const REPLY_TO  = 'sarwaralii785@gmail.com';
const SLIDES    = __DIR__ . '/slides/SkillTek-Agentic-AI-Orientation.pptx';

function out($a, $code = 200) { http_response_code($code); echo json_encode($a); exit; }

$id = isset($_GET['id']) ? (string)$_GET['id'] : '';
if (!preg_match('/^[A-Za-z0-9_-]{6,40}$/', $id)) out(['ok' => false, 'error' => 'bad id'], 400);

$ch = curl_init(N8N_MAIL . rawurlencode($id));
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_CONNECTTIMEOUT => 10]);
$raw = curl_exec($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
$m = json_decode((string)$raw, true);
if ($http !== 200 || !is_array($m)) out(['ok' => false, 'error' => 'engine unreachable'], 502);
if (empty($m['send'])) out(['ok' => true, 'sent' => false, 'reason' => $m['reason'] ?? '']);

$to = filter_var(trim((string)($m['to'] ?? '')), FILTER_VALIDATE_EMAIL);
if (!$to) out(['ok' => true, 'sent' => false, 'reason' => 'invalid email']);

$subject = '=?UTF-8?B?' . base64_encode((string)$m['subject']) . '?=';
$b1 = 'mix_' . bin2hex(random_bytes(8));
$b2 = 'alt_' . bin2hex(random_bytes(8));
$eol = "\r\n";

$body  = "--$b1$eol" . "Content-Type: multipart/alternative; boundary=\"$b2\"$eol$eol";
$body .= "--$b2$eol" . "Content-Type: text/plain; charset=UTF-8$eol" . "Content-Transfer-Encoding: base64$eol$eol";
$body .= chunk_split(base64_encode((string)$m['text'])) . $eol;
$body .= "--$b2$eol" . "Content-Type: text/html; charset=UTF-8$eol" . "Content-Transfer-Encoding: base64$eol$eol";
$body .= chunk_split(base64_encode('<!DOCTYPE html><html><body style="margin:0">' . (string)$m['html'] . '</body></html>')) . $eol;
$body .= "--$b2--$eol";
if (is_readable(SLIDES)) {
  $body .= "--$b1$eol" . "Content-Type: application/vnd.openxmlformats-officedocument.presentationml.presentation; name=\"SkillTek-Agentic-AI-Orientation.pptx\"$eol";
  $body .= "Content-Transfer-Encoding: base64$eol" . "Content-Disposition: attachment; filename=\"SkillTek-Agentic-AI-Orientation.pptx\"$eol$eol";
  $body .= chunk_split(base64_encode(file_get_contents(SLIDES))) . $eol;
}
$body .= "--$b1--";

$headers  = 'From: ' . FROM_NAME . ' <' . FROM . '>' . $eol;
$headers .= 'Reply-To: Sarwar Ali <' . REPLY_TO . '>' . $eol;
$headers .= 'MIME-Version: 1.0' . $eol;
$headers .= "Content-Type: multipart/mixed; boundary=\"$b1\"";

$ok = mail($to, $subject, $body, $headers, '-f' . FROM);
out(['ok' => $ok, 'sent' => $ok, 'to' => preg_replace('/(^.).*(@.*$)/', '$1***$2', $to)], $ok ? 200 : 500);
