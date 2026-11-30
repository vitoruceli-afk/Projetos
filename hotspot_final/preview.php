<?php
/*
 * Pré-visualização local (XAMPP) das páginas do hotspot.
 * Simula as variáveis $(...) e os blocos $(if)/$(elif)/$(else)/$(endif) do MikroTik.
 * NÃO enviar este arquivo para o roteador.
 *
 * Uso: http://localhost/hotspot_final/proposta/preview.php?p=login&erro=1
 */
$pagina = preg_replace('/[^a-z]/', '', $_GET['p'] ?? 'login');
$arquivo = __DIR__ . "/$pagina.html";
if (!is_file($arquivo)) { http_response_code(404); exit('página não encontrada'); }

$vars = [
    'link-login-only' => '#', 'link-login' => 'preview.php?p=login', 'link-logout' => 'preview.php?p=logout',
    'link-orig' => 'https://www.faesa.br/', 'link-orig-esc' => '', 'link-redirect' => '#', 'link-redirect-esc' => '#',
    'link-status' => '#', 'link-advert' => '#', 'mac-esc' => '',
    'chap-id' => '', 'chap-challenge' => '', 'trial' => 'no',
    'username' => isset($_GET['erro']) ? 'joao.silva' : '',
    'error' => isset($_GET['erro']) ? 'usuário ou senha incorretos' : '',
    'ip' => '10.20.30.45', 'mac' => 'A4:C3:F0:12:9B:7E', 'uptime' => '1h12m30s',
    'session-time-left' => '', 'bytes-in-nice' => '48.2 MiB', 'bytes-out-nice' => '312.7 MiB',
    'login-by' => 'http-chap', 'login-by-mac' => 'no', 'advert-pending' => 'no', 'blocked' => 'no',
    'refresh-timeout' => '', 'refresh-timeout-secs' => '', 'popup' => 'false',
];
if ($pagina === 'alogin') $vars['username'] = 'joao.silva';
if ($pagina === 'status') $vars['username'] = 'joao.silva';
if ($pagina === 'logout') $vars['username'] = 'joao.silva';
if ($pagina === 'error')  $vars['error'] = 'o servidor de autenticação não está respondendo. Tente novamente em instantes';

function cond(string $expr, array $v): bool {
    if (preg_match("/^([\w-]+)\s*(==|!=)\s*'([^']*)'$/", trim($expr), $m)) {
        $val = $v[$m[1]] ?? '';
        return $m[2] === '==' ? $val === $m[3] : $val !== $m[3];
    }
    return ($v[trim($expr)] ?? '') !== '';
}

$html = file_get_contents($arquivo);
// quebra em tokens de controle e texto
$partes = preg_split('/(\$\((?:if|elif) [^)]*\)|\$\((?:else|endif)\))/', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
$saida = ''; $pilha = [];  // cada nível: [ativoPai, jaCasou, ativoAgora]
$ativo = true;
foreach ($partes as $t) {
    if (preg_match('/^\$\(if (.*)\)$/', $t, $m)) {
        $c = $ativo && cond($m[1], $vars);
        $pilha[] = [$ativo, $c]; $ativo = $c;
    } elseif (preg_match('/^\$\(elif (.*)\)$/', $t, $m)) {
        [$pai, $casou] = end($pilha);
        $c = $pai && !$casou && cond($m[1], $vars);
        $pilha[count($pilha) - 1][1] = $casou || $c; $ativo = $c;
    } elseif ($t === '$(else)') {
        [$pai, $casou] = end($pilha); $ativo = $pai && !$casou;
    } elseif ($t === '$(endif)') {
        [$ativo] = array_pop($pilha);
    } elseif ($ativo) {
        $saida .= preg_replace_callback('/\$\(([\w-]+)\)/', fn($m) => htmlspecialchars($vars[$m[1]] ?? ''), $t);
    }
}
// no preview, não redirecionar nem submeter
$saida = str_replace(['http-equiv="refresh"', 'onload="startClock()"'], ['data-x="refresh"', ''], $saida);
$nav = '<div style="position:fixed;bottom:8px;left:8px;z-index:99;font:12px sans-serif;background:#222;color:#fff;padding:6px 10px;border-radius:6px;opacity:.85">'
     . 'Preview: <a style="color:#9cf" href="?p=login">login</a> · <a style="color:#9cf" href="?p=login&erro=1">login c/ erro</a> · '
     . '<a style="color:#9cf" href="?p=alogin">conectado</a> · <a style="color:#9cf" href="?p=status">status</a> · '
     . '<a style="color:#9cf" href="?p=logout">logout</a> · <a style="color:#9cf" href="?p=error">erro</a></div>';
echo str_replace('</body>', "$nav\n</body>", $saida);
