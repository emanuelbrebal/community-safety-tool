# Como contribuir

## Fluxo

1. Escolha uma issue (o backlog fica em Issues e Milestones).
2. Crie uma branch a partir da branch padrão: `tipo/slug`.
3. Faça commits pequenos, no padrão abaixo.
4. Abra um PR usando o template e referencie a issue com `Closes #número`.

## Branches

Formato `tipo/slug`, em minúsculas e com hífens. Exemplos: `fix/anonimato-props`, `feat/disco-media`, `docs/readme-provisorio`.

## Commits (Conventional Commits)

Formato: `tipo(escopo opcional): descrição curta no imperativo`.

| Tipo | Uso |
| --- | --- |
| `feat` | funcionalidade nova |
| `fix` | correção de bug |
| `refactor` | mudança interna sem alterar comportamento |
| `chore` | infra, tooling, manutenção |
| `docs` | documentação |
| `test` | testes e CI |

Exemplo: `fix(security): impede cadastro público de administrador`.

## Antes de abrir o PR

- Rode os testes e o build do front.
- Mantenha o PR restrito ao escopo da issue; problemas encontrados no caminho viram nova issue.
