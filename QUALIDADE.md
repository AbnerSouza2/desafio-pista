# Qualidade no Pista

Este texto é para quem entrar no time depois de mim. As regras do sistema estão em [docs/regras.md](docs/regras.md). Se o
código fizer uma coisa e o documento disser outra, vale o documento.

## Antes de todo merge

- Os testes precisam passar. Eles rodam sozinhos em todo PR, então depois de abrir é só esperar o sinal verde em
  `testes`. Enquanto não aparece, o GitHub não libera o merge. Se ficar vermelho, clique em Details para ver qual teste
  falhou, corrija e envie de novo na mesma branch.
- Todo bug corrigido entra com um teste que falhava antes da correção.
- Outra pessoa do time lê o PR. Aqui no repositório isso não está obrigatório porque estou sozinho, mas com quatro devs
  eu ligaria a aprovação de pelo menos uma pessoa.
- Se o PR mexe no banco, a descrição diz o que rodar para atualizar e o que acontece com os dados que já existem.

Teste passando não quer dizer que está tudo certo. Quando peguei o projeto os 8 testes passavam, mas uma carga com 150 °C
era reprovada, porque só testavam 140, 160 e 185. Na revisão, olhe também o que o teste deixou de fora.

Outro cuidado: o arquivo de teste precisa terminar em `Test.php`. O meu primeiro não terminava, não rodou e nada avisou.

## Que teste cada mudança pede

**Segurança:** quando mexer em login ou em qualquer busca de medição ou obra. Entre com um usuário de outra empresa e
tente ver, criar, alterar e excluir. Tudo tem que responder 404.

**API:** quando mexer em campo, regra ou cálculo. Teste o valor certo, os limites e o valor errado, tanto no cadastro
quanto na alteração. Boa parte dos bugs que achei estava na alteração, que não validava nada.

**Links:** quando mexer em rota, em endereço que a API devolve ou na documentação. Abra o link e veja se ele leva ao
lugar certo.

Se mudou só texto, basta conferir os links.

## Como registrar um defeito

Uma issue para cada defeito, com:

- a regra que foi quebrada, se tiver uma;
- os passos para repetir, com o usuário e os dados que usou;
- o que aconteceu e o que deveria acontecer;
- a prova, que pode ser a resposta da API;
- a gravidade.

A gravidade é uma destas:

- **Crítica:** uma empresa vê ou mexe nos dados de outra. Para o que está fazendo e corrige na hora.
- **Alta:** regra principal quebrada, resultado errado ou erro 500. É a próxima a ser corrigida.
- **Média:** dado errado aceito, sem mudar o resultado da obra. Entra na fila.
- **Baixa:** link quebrado ou documentação. Corrige quando mexer ali perto.

Antes de abrir, repita o problema. Se não testou, não escreva como se fosse certeza.

## O que automatizar

**Já roda sozinho:** os testes a cada PR. Eles cobrem a faixa de aprovação, o acesso entre empresas, a validação dos
dados, o resumo e a nova medição da mesma carga.

**Primeiro:** a conferência dos links, da API e da documentação, porque três dos bugs que ficaram abertos são de link
(#14, #15 e #16).

**Depois:** a conferência do estilo do código com o Pint, que já vem no projeto, e um aviso de dependência com falha de
segurança.

**Deixaria para mais tarde:** teste de carga e teste de tela. O sistema é pequeno e hoje não tem tela.
