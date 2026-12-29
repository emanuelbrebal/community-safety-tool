# Android (`celular.mjs`)

Mesma lógica do navegador, pelo `adb`. Serve para o app como ele é: teclado do sistema, letra grande do Android, permissão, botão voltar.

## Preparar

1. Android Platform Tools no PATH (ou `ADB=/caminho/adb`).
2. Um emulador do Android Studio, ou celular com depuração USB. `adb devices` deve listar **um**; com mais, defina `ANDROID_SERIAL`.
3. App instalado. No Expo: `npx expo run:android`, ou `adb install app.apk` com o APK do EAS. Expo Go não serve: o pacote na frente é o do Expo.

```
node $K/scripts/celular.mjs abrir com.exemplo.app --persona joao
```

`abrir` troca letra e tema do aparelho para os da persona; `fechar` devolve os originais. **Sempre feche**, mesmo depois de erro.

## Diferenças

- Tela lida pelo `uiautomator`: botões, campos e também os textos.
- Se o app abrir discador, WhatsApp ou navegador, o motorista só aceita `voltar` e `reabrir`: nada é tocado fora do app.
- `adb` não digita acento nem emoji. Isso é limite da ferramenta, não achado.
- `aparelho`, `daltonismo` e `rede` da persona não se aplicam: vale o aparelho ligado.
- Não gera teste automático. Caminho que mereça virar teste: escreva em [Maestro](https://maestro.dev).

## Sem aparelho por perto

- **Prévia**: `npx expo start --web` e use o `navegador.mjs`. Pega texto, fluxo e layout; não pega comportamento nativo.
- **Vários aparelhos de uma vez, com iPhone**: o projeto original faz isso no GitHub Actions, de graça em repositório público: [mobile-agent-testers](https://github.com/pierridotite/mobile-agent-testers). As personas daqui precisam ser reescritas no formato dele.
