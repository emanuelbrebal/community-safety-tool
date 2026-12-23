# Avisa Aí: diagrama do banco de dados

> Se o GitHub não renderizar o diagrama, use a versão em PNG: [imagem 1](img/banco-de-dados-1.png).


O diagrama abaixo mostra as tabelas, chaves (PK, FK, UK) e relações 1:N.

Gerado a partir do schema real: todas as migrations rodadas num PostgreSQL 16 limpo, na branch `docs/readme-screenshots`. As tabelas `cache`, `jobs`, `sessions` e `migrations` do Laravel ficam de fora.

```mermaid
erDiagram
    addresses {
        bigint id PK
        bigint community_id FK
        varchar zip_code
        varchar state
        varchar municipality
        varchar district
        varchar public_place
        varchar number
        varchar complement
        bigint user_id FK
    }
    comments {
        bigint id PK
        varchar message
        varchar image
        bigint publication_id FK
        timestamp created_at
        timestamp updated_at
        bigint user_id FK
    }
    communities {
        bigint id PK
        varchar community
        bool active
        varchar invite_code UK
    }
    community_user {
        bigint id PK
        bigint user_id FK
        bigint community_id FK
        varchar role
        timestamp created_at
        timestamp updated_at
    }
    housing_profile_answers {
        bigint id PK
        bigint user_id FK
        bigint address_id FK
        smallint question_id FK
        bool check
    }
    housing_profiles_questions {
        bigint id PK
        varchar question
        smallint section_id FK
    }
    incident_type {
        bigint id PK
        varchar incident
        varchar description
        smallint urgency_id FK
    }
    publication_address {
        bigint id PK
        varchar public_place
        varchar number
        varchar complement
        bigint publication_id FK
    }
    publication_media {
        bigint id PK
        varchar path
        bigint publication_id FK
    }
    publications {
        bigint id PK
        varchar title
        text message
        smallint incident_id FK
        smallint urgency_id FK
        date incident_date
        time incident_time
        bool anonymous
        bool active
        timestamp created_at
        timestamp updated_at
        bool solved
        int community_id FK
        bigint user_id FK
    }
    section_title {
        bigint id PK
        varchar section_title
    }
    urgency {
        bigint id PK
        varchar urgency
        varchar color
        varchar description
    }
    users {
        bigint id PK
        varchar first_name
        varchar surname
        varchar email UK
        varchar mobile_number
        varchar profile_picture
        varchar password
        bool active
        timestamp created_at
        timestamp updated_at
        timestamp terms_accepted_at
        bool is_demo
    }
    communities ||--o{ addresses : "community_id"
    users ||--o{ addresses : "user_id"
    publications ||--o{ comments : "publication_id"
    users ||--o{ comments : "user_id"
    communities ||--o{ community_user : "community_id"
    users ||--o{ community_user : "user_id"
    addresses ||--o{ housing_profile_answers : "address_id"
    housing_profiles_questions ||--o{ housing_profile_answers : "question_id"
    users ||--o{ housing_profile_answers : "user_id"
    section_title ||--o{ housing_profiles_questions : "section_id"
    urgency ||--o{ incident_type : "urgency_id"
    publications ||--o{ publication_address : "publication_id"
    publications ||--o{ publication_media : "publication_id"
    communities ||--o{ publications : "community_id"
    incident_type ||--o{ publications : "incident_id"
    urgency ||--o{ publications : "urgency_id"
    users ||--o{ publications : "user_id"
```

## Como ler

- **users** é o modelo único de pessoa. O papel em cada comunidade fica em **community_user** (um usuário pode ter papéis em comunidades diferentes).
- **publications** é o aviso do quadro. Ele aponta para a comunidade, o tipo de incidente, a urgência e o autor. A coluna `anonymous` esconde o autor para os moradores, mas a moderação continua vendo.
- **publication_address** e **publication_media** guardam o local e a foto do aviso.
- **housing_profiles_questions**, **section_title** e **housing_profile_answers** formam o questionário de perfil da moradia, respondido por endereço.

## Votação dos avisos (dezembro/2026)

- `publications`: `status` (`em_votacao`, `aprovado`, `rejeitado`), `voting_started_at`, `approved_at`. "Expirado" é calculado: em votação há 7 dias ou mais.
- `publication_approvals`: um voto por morador e aviso.
- O aviso é publicado com 3 aprovações de moradores ou a do síndico.
- `publication_reports`: uma denúncia por morador e aviso; `status` ganha `removido`.
- `users.last_seen_at`: define o morador ativo (acesso nos últimos 30 dias).
