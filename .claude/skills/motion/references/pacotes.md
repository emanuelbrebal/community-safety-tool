# Pacotes

Versão, licença e data conferidas no npm em 29/12/2026. Confira de novo antes de instalar.

**Primeiro o que já existe**: CSS, `@starting-style`, View Transitions e a biblioteca de componentes do projeto resolvem quase tudo. Pacote novo precisa de um motivo desta tabela.

| Preciso de | Vue | React | Observação |
|---|---|---|---|
| layout que se reorganiza, mola, gesto livre | `motion-v` 2.15.0 (MIT) | `motion` 15.0.3 (MIT) | carregue sob demanda (`LazyMotion`) |
| lista que entra, sai e reordena, sem ajuste fino | `@formkit/auto-animate` 0.11.0 (MIT) | igual | uma linha |
| folha arrastável | Reka UI `Drawer` | Base UI `Drawer` | `vaul-vue`: abandonado; `vaul`: sem versão desde dez/2024 |
| toast empilhado | `vue-sonner` 2.1.0 (MIT) | `sonner` 2.0.8 (MIT) | não para erro que exige ação |
| número que muda por ação da pessoa | `@number-flow/vue` 0.5.2 (MIT) | `number-flow` 0.6.2 (MIT) | nunca ao carregar |
| trilho com setas e pontos | `embla-carousel` 8.6.0 (MIT) | igual | arrastar simples: `scroll-snap` |
| linha do tempo, rolagem que conta história | `gsap` 3.15.1 | igual | licença própria, gratuita; só página de venda |
| rolagem suave | `lenis` 1.3.32 (MIT) | igual | nunca em app: briga com o toque |
| ilustração interativa | `@rive-app/canvas` 2.61.0 (MIT) | igual | desenhada no editor do Rive |
| Expo | — | `react-native-reanimated` 4.9.0 (MIT) | |

Fora: `@vueuse/motion`, sem versão desde mar/2025.

## Skills de terceiros que valem instalar

| Skill | Quando |
|---|---|
| `emilkowalski/skills` | `gestures` e `animate-expo`, quando o gesto é feito à mão ou o app é Expo |
| `greensock/gsap-skills` | página de venda com GSAP |
| `vercel-labs/agent-skills` → `react-view-transitions` | React 19.3+ ou Next |
| `LottieFiles/motion-design-skill` | vocabulário de marca. Cuidado: recomenda `ease-in` na saída e camada ambiente em laço, o contrário desta skill |
