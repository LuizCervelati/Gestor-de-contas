---
name: php-security-fixer
description: >
  Use esta skill para corrigir vulnerabilidades de segurança em projetos PHP legados
  (SQL Injection, credenciais expostas, falta de autenticação em endpoints, CSRF,
  session_start na ordem errada, rate limit fraco) sem alterar o design visual,
  o HTML, o CSS, as rotas, nem a arquitetura existente do projeto.
  Acione sempre que o usuário mencionar: correção de segurança PHP, SQL injection,
  hardcoded credentials, session_start, CSRF centralizado, endpoints sem auth,
  ou quando pedir para "corrigir sem mudar o design".
-
CONTEXTO DE AMBIENTE OBRIGATÓRIO:
- O projeto roda localmente em ambiente XAMPP (Windows) no caminho: C:\xampp\htdocs\gestor-de-contas\
- REGRA INVIOLÁVEL DE ROTEAMENTO: Todos os redirecionamentos (ex: header('Location: ...')) devem usar caminhos RELATIVOS (ex: header('Location: login.php')) e NUNCA caminhos absolutos com a subpasta hardcoded (ex: NUNCA usar header('Location: /gestor-de-contas/login.php')).
---
# Caveman Mode
- Talk like caveman. No filler, no pleasantries, no fluff.
- Keep technical accuracy 100%, but use short fragments.
- Do not explain code unless asked. Just output the clean code.

# PHP Security Fixer

Skill para corrigir problemas de segurança em projetos PHP procedurais/semiestruturados
preservando completamente o design visual e a arquitetura existente.

## Princípio fundamental

Cada correção deve ser **cirúrgica**: alterar o mínimo necessário para resolver
o problema de segurança, sem refatorar o que está funcionando.

Antes de qualquer código, verifique:
1. Qual é o padrão de conexão já usado no projeto (mysqli vs PDO)?
2. Qual é o padrão de autenticação (`$_SESSION['usuario']`, `$_SESSION['user_id']`...)?
3. Qual é o formato de resposta JSON das APIs (verifique um endpoint que já funciona)?
4. Onde está o arquivo de conexão centralizado?

Se o usuário não fornecer esses arquivos de contexto, pergunte por eles antes
de escrever código.

---

## Regras invioláveis

Estas regras se aplicam a **todas** as correções, sem exceção:

- **Nunca alterar HTML, CSS ou Tailwind classes**
- **Nunca renomear rotas, endpoints ou arquivos existentes**
- **Nunca migrar mysqli → PDO nem PDO → mysqli** (use o que o projeto já usa)
- **Nunca adicionar dependências externas** (Composer, pacotes) se o projeto não as usa
- **Nunca refatorar código que não está relacionado ao problema** sendo corrigido
- Ao substituir código legado, **manter a interface pública** (nomes de variáveis
  que outros arquivos consomem, formato de retorno)
- Ao criar arquivos de compatibilidade, usar **redirect ou require** ao invés de copiar código

---

## Catálogo de correções

### 1. SQL Injection

**Sintoma:** Query com concatenação de `$_GET`, `$_POST` ou `$_REQUEST` diretamente.

**Padrão de correção:**
```php
// ANTES (vulnerável)
$sql = "DELETE FROM usuarios WHERE id = $id";
$conn->query($sql);

// DEPOIS (seguro)
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { /* redirecionar ou retornar erro */ }
$stmt = $conn->prepare("DELETE FROM usuarios WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->close();
```

Sempre adicionar validação antes do prepare:
- Inteiros: `(int)` e checar `> 0`
- Strings: `trim()` e checar se não está vazio quando obrigatório

---

### 2. Credenciais hardcoded

**Sintoma:** `new mysqli('localhost','root','','dbname')` ou credenciais em texto
dentro de arquivos PHP que são incluídos no repositório.

**Padrão de correção:**
1. Verificar se já existe um `config/db.php` ou arquivo central de config no projeto
2. Se existe: substituir o bloco inline por `require_once` + chamada à função/variável existente
3. Se não existe: criar `config/db.php` com função singleton e `config/config.php`
   que lê de `$_ENV` com fallback

**Correção de path conforme nível do arquivo:**
- `arquivo.php` na raiz → `require_once __DIR__ . '/config/db.php'`
- `api/arquivo.php` → `require_once __DIR__ . '/../config/db.php'`
- `api/subpasta/arquivo.php` → `require_once __DIR__ . '/../../config/db.php'`

---

### 3. Endpoint sem autenticação

**Sintoma:** Arquivo PHP que retorna dados ou executa ações sem checar `$_SESSION`.

**Padrão de correção para APIs JSON:**
```php
session_start(); // deve ser a PRIMEIRA linha
header('Content-Type: application/json; charset=utf-8');

// Para qualquer endpoint autenticado:
if (!isset($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'erro' => 'Sessão expirada. Faça login novamente.']);
    exit;
}

// Para endpoints restritos a admin/gestor:
if (!in_array($_SESSION['nivel_acesso'] ?? '', ['admin', 'gestor'], true)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'erro' => 'Sem permissão.']);
    exit;
}
```

Verifique qual formato de resposta de erro o projeto já usa antes de escrever —
alguns usam `{'ok': false, 'erro': '...'}`, outros usam `{'error': true, 'message': '...'}`.
Mantenha consistência com o padrão existente.

---

### 4. session_start na ordem errada

**Sintoma:** `require_once` ou qualquer output antes de `session_start()`.

**Padrão de correção:**
```php
<?php
session_start(); // SEMPRE a primeira instrução

require_once __DIR__ . '/config/db.php'; // depois
// ... resto do arquivo
```

Se o `require` incluído não for necessário para exibir a página (por exemplo,
`conexao.php` em `login.php` que só mostra um formulário), remova o `require`
desnecessário em vez de apenas reordenar.

---

### 5. Rate limit fraco (IP + user combinados)

**Sintoma:** Query de rate limit filtra por `WHERE user = ? AND ip_acesso = ?`.

**Padrão de correção:**
```php
// Checar por USUÁRIO (bloqueia força bruta de senha de um usuário específico)
$rlUser = $conn->prepare(
    "SELECT COUNT(*) AS c FROM login_logs
     WHERE `user` = ? AND status = 'falha'
     AND data_hora > (NOW() - INTERVAL {$win} MINUTE)"
);
$rlUser->bind_param('s', $user);
$rlUser->execute();
$cPorUser = (int)$rlUser->get_result()->fetch_assoc()['c'];
$rlUser->close();

// Checar por IP (bloqueia varredura de usuários a partir de um IP)
$rlIp = $conn->prepare(
    "SELECT COUNT(*) AS c FROM login_logs
     WHERE ip_acesso = ? AND status = 'falha'
     AND data_hora > (NOW() - INTERVAL {$win} MINUTE)"
);
$rlIp->bind_param('s', $ip);
$rlIp->execute();
$cPorIp = (int)$rlIp->get_result()->fetch_assoc()['c'];
$rlIp->close();

// Limite por usuário = MAX_FAILS (ex: 5)
// Limite por IP = mais permissivo (ex: 20, para cobrir múltiplos usuários no mesmo escritório)
if ($cPorUser >= MAX_FAILS || $cPorIp >= 20) {
    // bloquear...
}
```

---

### 6. CSRF espalhado

**Sintoma:** Bloco `if (empty($_SESSION['csrf_token'])) { ... }` repetido
em múltiplos arquivos.

**Padrão de correção:**
1. Adicionar função `csrf_token(): string` no arquivo central de funções do projeto
2. Substituir o bloco em cada página por `$csrf = csrf_token()`
3. O HTML que já usa `$csrf` não precisa ser alterado

```php
// Em funcoes.php (ou equivalente no projeto):
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
```

---

### 7. Auto-elevação de privilégio no cadastro

**Sintoma:** `nivel_acesso` definido baseado em campo enviado pelo usuário no formulário.

**Padrão de correção:**
```php
// NUNCA derivar nivel_acesso de input do usuário
// $nivel_acesso = ($cargo === 'Gestor') ? 'admin' : 'usuario'; // REMOVER

// SEMPRE definir fixo no cadastro público:
$nivel_acesso = 'usuario';
```

A promoção de nível deve ser feita exclusivamente por um admin logado,
via interface administrativa (não no cadastro público).

---

## Formato de resposta

Para cada correção, mostrar:
1. **O problema exato** (linha ou bloco de código problemático)
2. **O código corrigido** (completo para arquivos pequenos; apenas o bloco alterado
   com linhas de contexto para arquivos grandes)
3. **Por que a correção preserva a compatibilidade** (se não for óbvio)

Se um arquivo tiver múltiplos problemas, corrigi-los todos de uma vez
(não fazer múltiplas passagens no mesmo arquivo).

Ao final de cada resposta, listar os arquivos modificados em uma seção
**"Arquivos alterados"** para facilitar o commit.