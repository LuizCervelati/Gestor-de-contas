<div align="center">

<img src="img/logo.png" alt="Gestor de Contas Logo" width="180"/>

# Gestor de Contas

**Sistema de gestão de contas hospitalares com controle de fluxo por setores, SLA automático e rastreabilidade completa.**

[![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![MySQL](https://img.shields.io/badge/MySQL-10.4-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://mysql.com)
[![jQuery](https://img.shields.io/badge/jQuery-3.6-0769AD?style=for-the-badge&logo=jquery&logoColor=white)](https://jquery.com)
[![DataTables](https://img.shields.io/badge/DataTables-1.13-00ACD7?style=for-the-badge)](https://datatables.net)
[![License](https://img.shields.io/badge/Licença-MIT-green?style=for-the-badge)](LICENSE)

</div>

---

## Sobre o Projeto

O **Gestor de Contas** é um sistema web de gerenciamento de contas hospitalares desenvolvido como Trabalho de Conclusão de Curso (TCC). Ele organiza o fluxo de contas de pacientes entre setores hospitalares — **Auditoria**, **Faturamento** e **SAME** — com controle de prazos (SLA), histórico completo de movimentações e gestão de usuários por nível de acesso.

### Fluxo Principal

```
Entrada de Contas
      │
      ▼
┌─────────────┐     ┌─────────────┐     ┌─────────────┐
│  AUDITORIA  │────▶│ FATURAMENTO │────▶│    SAME     │
└─────────────┘     └─────────────┘     └─────────────┘
                                               │
                                               ▼
                                       ┌─────────────┐
                                       │   FECHADAS  │
                                       └─────────────┘
```

Cada conta possui um prazo automático de **6 dias (144h)** com três status:

| Status | Intervalo | Cor |
|---|---|---|
| ✅ Vigente | < 72h | Verde |
| ⚠️ Atrasada | 72h – 144h | Amarelo |
| ❌ Vencida | > 144h | Vermelho |

---

## Funcionalidades

- **Dashboard** com contadores em tempo real e gráficos de distribuição (Chart.js)
- **Gestão de contas** com tabelas interativas (busca, filtro, paginação via DataTables)
- **Transferência de contas** entre setores com prazo automático
- **Fechamento e reabertura** de contas com registro de responsável
- **Controle de usuários** com três níveis: `admin`, `gestor` e `usuario`
- **Trilha de auditoria** completa com IP, ação, setor origem/destino e timestamp
- **Logs de acesso** com controle de tentativas e bloqueio automático
- **Recuperação de senha** por e-mail ou CPF com código de verificação
- **Notificações** para solicitações pendentes de reset de senha
- **Relatórios** filtráveis por status (Vigente, Atrasada, Vencida)
- **Sidebar responsiva** com colapso automático

---

## Tecnologias

| Camada | Tecnologia |
|---|---|
| Backend | PHP 8.2 (procedural + mysqli) |
| Banco de Dados | MySQL / MariaDB 10.4 |
| Frontend | HTML5, CSS3 (19k linhas), JavaScript |
| Interatividade | jQuery 3.6.0 |
| Tabelas | DataTables 1.13.4 |
| Gráficos | Chart.js |
| Ícones | Font Awesome 5.15.4 |
| Servidor local | XAMPP |

---

## Estrutura do Banco de Dados

```
gestor_tcc
├── contas               — contas de entrada
├── auditoria            — contas em auditoria
├── faturamento          — contas em faturamento
├── same                 — contas no SAME
├── fechadas             — contas encerradas
├── usuarios             — usuários do sistema
├── logs                 — trilha de auditoria de movimentações
├── login_logs           — registros de acesso e falhas
├── notificacoes         — solicitações de recuperação de senha
└── password_resets      — tokens de redefinição de senha
```

---

## Instalação

### Pré-requisitos

- [XAMPP](https://www.apachefriends.org/) com PHP 8.x e MySQL
- Navegador moderno

### Passo a passo

**1. Clone o repositório**

```bash
git clone https://github.com/LuizCervelati/Gestor-de-contas.git
cd Gestor-de-contas
```

**2. Coloque na pasta do servidor**

Mova o projeto para `C:/xampp/htdocs/gestor-de-contas/`

**3. Configure o banco de dados**

- Inicie o XAMPP (Apache + MySQL)
- Acesse o phpMyAdmin: `http://localhost/phpmyadmin`
- Crie o banco `gestor_tcc`
- Importe o arquivo `banco/gestor_tcc.sql`

**4. Configure as credenciais**

Copie o arquivo de exemplo e preencha com seus dados:

```bash
cp config/config.example.php config/config.php
```

```php
// config/config.php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'gestor_tcc');
```

**5. Acesse o sistema**

```
http://localhost/gestor-de-contas/login.php
```

### Credenciais padrão

| Usuário | Senha | Nível |
|---|---|---|
| `admin` | `admin123` | Administrador |

> Altere a senha após o primeiro acesso.

---

## Estrutura de Pastas

```
gestor-de-contas/
├── api/                  # Endpoints REST (JSON)
│   ├── auth/             # Recuperação de senha
│   └── contas/           # Fechar / reabrir contas
├── config/               # Configuração de banco e helpers
├── img/                  # Logo e ícones
├── partials/             # Componentes reutilizáveis (sidebar)
├── relatorios/           # Relatórios por status
├── script/               # JavaScript auxiliar
├── setores/              # Views por setor (auditoria, faturamento, same, fechadas)
├── src/                  # Classes PHP
├── style/                # CSS
├── banco/                # SQL de schema e dados de exemplo
├── index.php             # Dashboard
├── login.php             # Tela de login
├── todas_contas.php      # Visão geral de todas as contas
├── usuarios.php          # Gestão de usuários
├── log.php               # Trilha de auditoria
└── notificacao.php       # Central de notificações
```

---

## Segurança

- Senhas com hash **bcrypt** (`password_hash`)
- Proteção contra força bruta: bloqueio após **5 tentativas** em 10 minutos
- **Tokens CSRF** em todos os formulários
- Prepared statements para todas as queries com dados externos
- Sessões PHP com controle de nível de acesso por rota
- Arquivo `.env` e `config/config.php` ignorados pelo `.gitignore`

---

## Níveis de Acesso

| Nível | Permissões |
|---|---|
| `usuario` | Visualizar e movimentar contas do próprio setor |
| `gestor` | Tudo do usuário + gerenciar usuários da equipe |
| `admin` | Acesso total: usuários, logs, todas as contas |

---

## Contribuição

Este projeto foi desenvolvido como TCC. Contribuições são bem-vindas via Pull Request.

1. Faça um fork
2. Crie sua branch: `git checkout -b feature/minha-feature`
3. Commit: `git commit -m 'Adiciona minha feature'`
4. Push: `git push origin feature/minha-feature`
5. Abra um Pull Request

---

## Autor

**Luiz Cervelati**
[GitHub](https://github.com/LuizCervelati)

---

<div align="center">
Desenvolvido como Trabalho de Conclusão de Curso · 2025
</div>
