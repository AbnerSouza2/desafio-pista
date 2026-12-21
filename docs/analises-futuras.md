# Análises futuras

Sugestões que surgiram enquanto eu testava o Pista. Nenhuma delas está nas regras, então não abri como defeito: são
riscos que eu levaria para o time decidir. Os defeitos estão nas issues #1 a #16.

## Guardar quem alterou a medição
A API só mostra quem registrou. Quando a Ana alterou uma medição da Carla, continuou aparecendo só o nome da Carla.
Como a temperatura define a aprovação, eu guardaria quem mudou, quando, e o valor anterior.

## Limitar as tentativas de login
Errei a senha 15 vezes seguidas e o sistema respondeu 401 em todas, sem bloquear nem atrasar.

## Dar validade ao token
O token de acesso não expira (`expiration` está como `null` em `config/sanctum.php`). Se vazar, vale até alguém apagar.

## Por onde eu começaria
1. O histórico de quem alterou.
2. Login e token, depois de decidir com o time o limite de tentativas e o tempo de validade.
