# TechShop — Mini E-commerce de Eletrónicos

## Como instalar no XAMPP (Windows)

### Passo 1 — Copiar o projeto
1. Copia a pasta `techshop` inteira para:
   ```
   C:\xampp\htdocs\techshop\
   ```

### Passo 2 — Iniciar o XAMPP
1. Abre o **XAMPP Control Panel**
2. Clica **Start** no **Apache**
3. Clica **Start** no **MySQL**

### Passo 3 — Criar a base de dados
1. Abre o browser e vai a: `http://localhost/phpmyadmin`
2. Clica em **Nova** (lado esquerdo)
3. Escreve o nome: `techshop` e clica **Criar**
4. Clica no separador **SQL**
5. Copia e cola todo o conteúdo do ficheiro `database.sql`
6. Clica **Executar**

### Passo 4 — Abrir o projeto
- Vai a: `http://localhost/techshop/`

---

## Credenciais de teste

| Tipo          | Email                  | Senha      |
|---------------|------------------------|------------|
| Administrador | admin@techshop.com     | Admin@123  |

---

## Estrutura de pastas explicada

```
techshop/
│
├── backend/              ← Todo o código PHP (servidor)
│   ├── config/
│   │   ├── database.php  ← Ligação à base de dados
│   │   └── app.php       ← Configurações gerais
│   │
│   ├── models/           ← Acesso a dados (queries SQL)
│   │   ├── UserModel.php
│   │   ├── ProductModel.php
│   │   └── OrderModel.php
│   │
│   ├── controllers/      ← Lógica de negócio
│   │   ├── AuthController.php
│   │   ├── ProductController.php
│   │   └── OrderController.php
│   │
│   ├── endpoints/        ← Pontos de entrada HTTP (recebem pedidos do frontend)
│   │   ├── auth.php
│   │   ├── products.php
│   │   └── orders.php
│   │
│   └── helpers/          ← Funções reutilizáveis
│       ├── response.php  ← jsonSuccess() / jsonError()
│       ├── auth.php      ← sessões e permissões
│       └── lang.php      ← sistema de traduções
│
├── frontend/             ← HTML, CSS e JavaScript
│   ├── css/
│   │   ├── main.css      ← estilos globais + modo escuro
│   │   └── components.css← componentes reutilizáveis
│   │
│   ├── js/
│   │   ├── services/     ← comunicação com o backend (fetch)
│   │   │   ├── api.js
│   │   │   └── auth.js
│   │   └── modules/      ← lógica por página
│   │       ├── cart.js
│   │       └── lang.js
│   │
│   ├── pages/            ← páginas HTML
│   │   ├── login.html
│   │   ├── register.html
│   │   ├── products.html
│   │   ├── cart.html
│   │   ├── orders.html
│   │   └── admin.html
│   │
│   └── components/       ← partes reutilizáveis da UI
│       ├── navbar.html
│       └── footer.html
│
├── lang/                 ← Ficheiros de tradução
│   ├── pt.php            ← Português
│   └── fr.php            ← Français
│
├── exports/              ← CSVs e PDFs gerados
├── database.sql          ← Script de criação da BD
└── index.html            ← Página principal
```

---

## Fases de desenvolvimento

- [x] **Fase 1** — Base de dados e estrutura de pastas
- [ ] **Fase 2** — Autenticação (registo, login, logout, recuperar senha)
- [ ] **Fase 3** — Frontend responsivo (HTML/CSS, modo escuro, idiomas)
- [ ] **Fase 4** — Loja e carrinho (produtos, CRUD, encomendas)
- [ ] **Fase 5** — API externa e exportação (CSV/PDF)
