# Validação — 24/10/2026

## Executado e aprovado

- Sintaxe de todos os arquivos PHP, com PHP CLI 8.5.5 disponível nesta máquina.
- 35 verificações de domínio: 11 EGF (8 originais e 3 novos), validação, prompts removidos, transições, formulário obrigatório, conteúdo de IA protegido, quiz parcial, bloqueio de alteração de opção, nota recalculada, conclusão imutável, fonte obrigatória e rubrica de score.
- Runtime com banco e Gradebook simulados: usuário/atividade separados, mesma tentativa na reabertura, nota 50 apesar de percentual 100 enviado pelo cliente, envio idempotente, revisões, falha/reenvio de nota e cache de geração.
- JavaScript em contexto simulado: inicialização pelo estado do servidor mesmo sem localStorage, serialização de salvamentos, salvamento antes da IA, falha e repetição, conflito de revisão, retomada de quiz e bloqueio de avanço após falha de geração/julgamento avaliativo.
- Sintaxe do JavaScript executável do player após os hooks e do bridge.
- Empacotamento reproduzível, estrutura do ZIP, integridade CRC e SHA-256.

## Aceite manual confirmado no Moodle

- O usuário instalou o pacote 0.1.1 e confirmou Moodle 5.0.7+ (Build: 20260519).
- O primeiro upload da biblioteca ficou carregando; a correção foi distribuída no pacote 0.1.2 e o usuário confirmou que o upload passou.
- O EGF `moodle-quiz-offline` foi criado como atividade e concluído por uma conta de aluno matriculada; a nota apareceu no livro de notas.
- A atividade foi reaberta com o mesmo aluno, mantendo conclusão e nota; um segundo aluno teve progresso independente.
- Com a configuração do OpenRouter, o EGF `moodle-quiz-ai` gerou conteúdo e a nota do quiz funcionou. O usuário também confirmou que o EGF `moodle-score-ai` concluiu a avaliação `score` via Decisions e registrou a nota. Os dois caminhos de IA foram confirmados no ambiente.

## Não executado / pendente

- Compatibilidade com outras versões de Moodle, backup/restauração e testes PHPUnit integrados de File API, Gradebook e privacidade.
- Chromium/Playwright: o teste está em `scripts/test.mjs`, mas a execução foi bloqueada pelo sandbox ao registrar o processo Chromium (`MachPortRendezvousServer: Permission denied`). Não houve validação visual em navegador real.
- Docker: o socket local foi recusado por permissão. Nenhum contêiner foi iniciado ou alterado.
- A versão foi confirmada em Notificações: **Moodle 5.0.7+ (Build: 20260519)**. O pacote 0.1.2 usa requisito mínimo `2025041407` e ramo alvo `500`. A instalação foi testada pelo usuário nesse ambiente; a validação manual não certifica outras versões.

O teste manual confirmou o caminho principal da POC. A geração e o julgamento por IA foram aceitos no Moodle informado; os itens acima seguem sem validação.

## Ajuste ao ambiente informado — pacote 0.1.2

- Substituído o alvo provisório Moodle 5.1 pelo Moodle 5.0.7 informado pelo usuário; versão interna conferida no [arquivo oficial do release](https://github.com/moodle/moodle/blob/v5.0.7/version.php).
- Revistas as APIs de módulo, Gradebook, locks e sessão no ramo Moodle 5.0. Não foi identificada necessidade de alterar a execução do plugin para essas APIs.
- Corrigidos os caminhos de instalação e PHPUnit para `mod/`, pois o diretório `public/` é uma alteração introduzida no Moodle 5.1.
- Pacote anterior preservado como histórico; instalar o ZIP **0.1.2** para este teste. Nenhuma migração de banco foi necessária.
- Testes locais e verificação do ZIP repetidos antes do teste manual; o upload bloqueado que ocorreu no primeiro teste foi corrigido no pacote 0.1.2.

## Confirmação do ambiente

O usuário confirmou Moodle **5.0.7+ (Build: 20260519)** em Notificações. O pacote 0.1.2 já aceita esse requisito de versão; não houve alteração de código ou do ZIP nesta confirmação. O seletor mencionado está em Server → Environment e apenas seleciona os requisitos a verificar. A biblioteca e o fluxo principal foram aceitos manualmente pelo usuário.

## Correção do upload da biblioteca — pacote 0.1.2

O usuário informou que `/mod/edukorsplayer/library.php` permanecia carregando ao salvar. A validação do formulário chamava `moodleform::get_file_content()`, que consulta internamente `is_validated()` e podia reentrar na validação. O formulário agora lê o arquivo temporário diretamente da área `user/draft` durante a validação. O pacote 0.1.2 inclui essa correção. A instalação atual precisa receber a atualização do plugin; o ZIP já instalado não muda sozinho. O arquivo atualizado está em `dist/mod_edukorsplayer-0.1.2.zip`.

## Incorporação ao repositório oficial — 25/10/2026

- Projeto movido para `edukors_graph/plugin/`, preservando código, exemplos, testes e arquivos locais. O plano antigo em `.trash/` fica ignorado pelo Git.
- README renomeado para `plugin.README.md`, com contexto, manutenção e licenças atualizados.
- Aprovados: 35 verificações de domínio, runtime, JavaScript, sintaxe PHP no empacotamento, integridade CRC e estrutura do ZIP, links locais dos READMEs e `git diff --check`.
- Os seis hashes de `docs/upstream.json` conferem com os arquivos atuais do repositório.
- Revisados endpoint de sessão/sesskey, locks e revisões, persistência e notas, biblioteca, provider de privacidade e scripts. A incorporação não alterou código de execução ou versão do módulo.
- Moodle real, PHPUnit integrado e Chromium não foram executados nesta incorporação; o aceite anterior e as pendências continuam aplicáveis. Esta revisão não é uma auditoria completa de segurança.
