# Sobre a entrega

Gastei cerca de 4 horas.

## Uso de IA

Usei o Claude para ajudar a procurar alguns defeitos na lógica do código e para escrever algumas issues, os testes e os
documentos. Ajustes mais simples no código, como trocar os sinais para `>=`, e alguns outros eu fiz na mão mesmo. Eu
repeti os defeitos das issues #1 a #10 na API, decidi as regras do pedido novo, revisei e fiz os PRs. Os testes das
issues #11 a #16 quem rodou foi a IA.

No Git, pedi um commit por correção, separado em `test` e `fix`, e cada assunto na sua branch. Os commits da primeira
correção eu fiz na mão, e os das outras a IA preparou no meu computador. Quem subiu tudo fui eu: enviei as branches, abri
os PRs e fiz os merges um por um. A regra que bloqueia o merge com teste falhando também fui eu que configurei no GitHub.

Onde a resposta dela não serviu:

- Para a obra sem medição, ela sugeriu devolver a temperatura média como `null`, sem ter lido as regras. Mandei ler a
  documentação antes de continuar, e a regra 7 pede tudo zerado.
- Numa issue, ela quis incluir um problema que só tinha visto no código. Pedi para testar antes de registrar.

Também teve coisa que ela não tinha apontado. Testando o acesso entre empresas, vi que a Ana alterava uma medição e
continuava aparecendo só o nome da Carla, que registrou. O sistema não guarda quem alterou. Como nenhuma regra pede isso,
deixei como sugestão em [analises-futuras.md](analises-futuras.md).

## O que ficou de fora

As issues #14, #15 e #16, de gravidade média e baixa. Preferi usar o tempo no pedido novo e nos testes automáticos.
