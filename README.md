# IPCA — Sistema de Gestão Académica

## Instalação

### 1. Base de dados
1. Abre o **phpMyAdmin** ou o MySQL Workbench
2. Importa o ficheiro `ipca_completo.sql`
3. Isso cria a base de dados `ipca` com todas as tabelas e dados de exemplo

### 2. Configuração PHP
1. Copia a pasta `ipca/` para o teu servidor (ex: `htdocs/ipca` no XAMPP)
2. Edita `config/db.php` com as tuas credenciais:
   ```php
   define('DB_USER', 'root');   // teu utilizador MySQL
   define('DB_PASS', '');       // tua password MySQL
   ```
3. Cria a pasta `uploads/fotos/` com permissões de escrita (já incluída)

### 3. Acesso
Abre `http://localhost/ipca/` no browser.

---

## Contas de teste

| Utilizador | Password   | Perfil                    |
|------------|------------|---------------------------|
| `gestor1`  | `password` | Gestor Pedagógico         |
| `aluno1`   | `password` | Aluno                     |
| `func1`    | `password` | Funcionário Serv. Acad.   |

---

## Estrutura de ficheiros

```
ipca/
├── index.php                  → Redireciona para login/dashboard
├── login.php                  → Página de login
├── logout.php                 → Termina sessão
├── dashboard.php              → Dashboard por perfil
├── ipca_completo.sql          → Script SQL completo
│
├── config/
│   ├── db.php                 → Ligação PDO à base de dados
│   └── auth.php               → Gestão de sessão e autorização
│
├── includes/
│   ├── header.php             → Cabeçalho + navegação
│   └── footer.php             → Rodapé
│
├── aluno/
│   ├── ficha.php              → Preencher/submeter ficha de aluno
│   ├── matricula.php          → Pedido de matrícula
│   └── estado.php             → Consultar estado dos pedidos e notas
│
├── funcionario/
│   ├── matriculas.php         → Aprovar/rejeitar matrículas
│   └── pautas.php             → Criar pautas e lançar notas
│
├── gestor/
│   ├── cursos.php             → CRUD de cursos
│   ├── disciplinas.php        → CRUD de disciplinas
│   ├── plano_estudos.php      → Associar disciplinas a cursos
│   └── fichas.php             → Validar fichas de aluno
│
├── uploads/fotos/             → Fotografias dos alunos
│
└── assets/
    ├── css/style.css          → Estilos globais
    └── js/main.js             → JavaScript (preview foto, confirmações)
```

---

## Fluxos implementados

### RF1 — Autenticação
- Login com `password_verify` (bcrypt)
- Sessão com expiração por inatividade (1 hora)
- Acesso restrito por perfil em todas as páginas

### RF2 — Cursos e Plano de Estudos (Gestor)
- CRUD de cursos com ativar/desativar
- CRUD de disciplinas com créditos ECTS
- Associação de disciplinas ao plano com ano/semestre
- Restrição de duplicados (constraint UNIQUE na BD)

### RF3 — Ficha de Aluno
- Estados: Rascunho → Submetida → Aprovada | Rejeitada
- Upload de fotografia (JPG/PNG, máx 2MB)
- Gestor valida com observações obrigatórias na rejeição
- Auditoria: quem validou e quando

### RF4 — Matrícula
- Aluno só pode pedir matrícula com ficha aprovada
- Estados: Pendente → Aprovada | Rejeitada
- Funcionário decide com observações
- Auditoria: quem decidiu e quando

### RF5 — Pautas
- Funcionário cria pauta por disciplina/ano/época
- Alunos elegíveis adicionados automaticamente
- Lançamento e edição de notas (0–20)
- Consulta de histórico por pauta
