# Roteiro de aceite no Moodle

Ambiente confirmado em Administração do site → Notificações: **Moodle 5.0.7+ (Build: 20260519)**, com pacote 0.1.2. Registre antes de começar a versão do PHP, banco, URL e data do teste. O seletor em Site administration → Server → Environment apenas verifica requisitos da versão selecionada; não altera a instalação. Se o teste usar outra versão, ajuste e valide a compatibilidade antes de instalar.

## Primeiro, sem IA

1. Instale o ZIP. Confirme que cinco tabelas do componente foram criadas e que a atividade aparece como Edukors Graph.
2. Como administrador, carregue `samples/moodle-quiz-offline.egf`. Teste um JSON inválido: ele deve ser recusado sem criar registro.
3. Renomeie o cadastro. Crie duas atividades usando esse EGF e `q1`, com nota máxima 100.
4. Matricule dois alunos. Um aluno não deve conseguir abrir `/mod/edukorsplayer/library.php`; um usuário não matriculado não deve abrir a atividade nem sua API.
5. Como aluno A, avance, preencha parte do formulário e aguarde “Salvo no Moodle”. Feche e entre em outro navegador com o mesmo usuário; confira o texto.
6. Responda apenas a primeira pergunta do quiz, espere salvar e reabra em outro navegador. A resposta deve estar preservada e bloqueada para alteração.
7. Acerte uma das duas perguntas. Conclua e confirme **50** no livro de notas. Reabra: estado e nota devem permanecer iguais, sem nova tentativa ou novo item de nota.
8. Entre como aluno B: a atividade deve começar do início. Abra a segunda atividade como A: também deve começar do início.
9. Substitua o cadastro por outro EGF, depois exclua o cadastro. Ambas as atividades já criadas devem continuar usando o conteúdo anterior.
10. Abra a mesma tentativa em duas abas. Avance em uma e tente avançar na outra: deve aparecer aviso de conflito, sem sobrescrever a primeira.
11. Desconecte a rede ao salvar. O avanço deve permanecer sem confirmação, com erro visível. Reconecte e repita/recarregue.
12. Envie uma requisição sem `sesskey`, tente alterar ID de aluno no corpo, saltar nós e enviar `vars.q1.percent = 100` com respostas erradas: o acesso/transição deve ser recusado ou o valor de nota ignorado. A identidade vem da sessão, nunca do corpo.

## Depois, com IA real

1. Configure a chave e o modelo de geração nas configurações administrativas; use `samples/moodle-quiz-ai.egf` com `q1`.
2. Execute até `dm1`. Reabra antes de avançar e confirme que o conteúdo não mudou e que não ocorreu nova geração para o mesmo nó.
3. Faça o restante do percurso e confira a nota. Use uma chave inválida em teste controlado: o nó de geração deve oferecer nova tentativa e não permitir pular conteúdo não gerado.
4. Configure um modelo Decisions versionado e use `samples/moodle-score-ai.egf` com `s1`.
5. Conclua e compare a nota com `s1.percent` no resultado salvo do servidor. Reenviar um percentual arbitrário pelo cliente não deve alterar a nota.
6. Provoque falha no julgamento de `s1`: deve permanecer nesse passo com ação de tentar novamente, sem atribuir nota fictícia. Restaure a configuração e retome.
7. Confira os limites de chamadas com valores pequenos. Falhas também contam para o limite.

## Ciclo de vida

- Execute o teste PHPUnit incluído com banco de teste: ele cobre snapshot, exclusão do cadastro, isolamento de tentativas, conclusão, Gradebook e remoção da atividade.
- Exporte os dados de um usuário pelas ferramentas de privacidade e confira respostas, conteúdo gerado e registros de IA.
- Apague os dados pessoais de um usuário e confirme que o outro permanece intacto.
- Exclua uma atividade: suas tentativas, resultados, registros de chamadas, snapshot e item de nota devem ser removidos; a outra atividade deve permanecer intacta.

Só marque a POC como aceita depois desses testes no Moodle escolhido. Esta pasta permanece independente até essa confirmação técnica.
