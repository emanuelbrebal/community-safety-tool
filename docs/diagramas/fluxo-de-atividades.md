# ComunidadeAlerta: diagramas de atividades

> Se o GitHub não renderizar o diagrama, use a versão em PNG: [imagem 1](img/fluxo-de-atividades-1.png) · [imagem 2](img/fluxo-de-atividades-2.png).


Os fluxos abaixo seguem o código atual: rotas em `routes/web.php`, `PublicationPolicy`, `PublicationService`, `DemoController` e os controllers de login e cadastro.

## 1. Entrada: visitante, demonstração ou cadastro por convite

```mermaid
flowchart TD
    subgraph VIS[Visitante]
        A([Início]) --> B[Abre a landing em /]
        B --> C{O que quer fazer?}
    end
    C -- Ver o sistema --> D{Modo demo ligado?}
    D -- não --> D1[Rota demo responde 404]
    D -- sim --> E[Escolhe Entrar como morador ou como síndico]
    E --> F[Servidor busca o usuário de demonstração]
    F --> G[Cria a sessão e vai para o feed]
    C -- Já tenho conta --> H[Preenche e-mail e senha em /login]
    H --> I{Credenciais válidas e conta ativa?}
    I -- não --> H
    I -- sim --> G
    C -- Quero me cadastrar --> J[Abre o cadastro e informa o código de convite da comunidade]
    J --> K{Dados válidos e termos aceitos?}
    K -- não --> J
    K -- sim --> L[Cria o usuário e o papel na comunidade]
    L --> G
    G --> M([Feed da comunidade])
```

## 2. Publicar um aviso e a moderação do síndico

```mermaid
flowchart TD
    subgraph MOR[Morador]
        A([Feed]) --> B[Abre Nova publicação]
        B --> C[Preenche título, descrição, tipo de incidente, urgência, data, hora e local]
        C --> D{Anexa foto?}
        D -- sim --> E[Escolhe a imagem]
        D -- não --> F{Publicar como anônimo?}
        E --> F
        F --> G[Envia o formulário]
    end
    subgraph SRV[Servidor]
        G --> H{Dados válidos e imagem permitida?}
        H -- não --> I[Volta ao formulário com erros]
        H -- sim --> J[Transação: grava publicação, endereço e mídia]
        J --> K[Aviso entra no feed, ordenado por urgência]
    end
    I --> C
    subgraph FEED[Quem lê o feed]
        K --> L{Aviso é anônimo?}
        L -- sim --> M[Moradores veem o conteúdo sem o autor]
        L -- sim --> N[Síndico vê o autor, marcado como visível à moderação]
        L -- não --> O[Todos veem o autor]
    end
    subgraph SIN[Síndico da comunidade]
        M --> P{Precisa agir?}
        N --> P
        O --> P
        P -- Acionar autoridades --> Q[Policy changeStatus: só síndico da comunidade]
        Q --> R[Aviso é marcado como resolvido]
        P -- Retirar do ar --> S[Policy deactivate: autor ou síndico]
        S --> T[Aviso é desativado]
        T --> U{Reativar depois?}
        U -- sim --> V[Policy reactivate: autor ou síndico]
        V --> K
        P -- Nada --> W([Fim])
        R --> W
        U -- não --> W
    end
```

**Quem pode o quê:** o autor do aviso e o síndico da comunidade podem editar, desativar e reativar. Só o síndico aciona as autoridades. Conta inativa não passa em nenhuma Policy.
