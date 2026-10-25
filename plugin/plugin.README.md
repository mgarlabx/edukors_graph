# Edukors Graph — plugin de atividade Moodle

Plugin de atividade Moodle mantido na pasta `plugin/` do repositório oficial [Edukors Graph](../README.md). Esta integração está em fase de prova de conceito (POC). O código, os testes, os exemplos e o pacote instalável estão nesta pasta. O ZIP é autossuficiente: o restante do repositório não precisa estar no servidor Moodle.

O plugin executa cursos `.egf` diretamente no Moodle, usando a identidade, a matrícula, o armazenamento e o livro de notas da plataforma. É uma alternativa ao [servidor player com LTI](../player/player.README.md): não exige um servidor Edukors separado nem registro LTI.

**Estado:** fluxo principal da POC validado pelo usuário no Moodle **5.0.7+ (Build: 20260519)**: upload da biblioteca, nota de quiz, retomada e isolamento entre alunos, geração de conteúdo pelo OpenRouter e avaliação `score` pela API Decisions. Não há declaração de compatibilidade com outras versões.

O pacote atual é **0.1.2-poc**. Ele corrige um ciclo na validação do upload da biblioteca, que podia manter a tela de salvamento carregando. Ele substitui os ZIPs 0.1.0 e 0.1.1. O requisito mínimo é Moodle 5.0.7 (`2025041407`), que também aceita o 5.0.7+ informado; o fluxo principal foi validado no ambiente informado. O seletor em Site administration → Server → Environment escolhe a versão cujos requisitos serão verificados e não altera a instalação.

O nome interno é **`edukorsplayer`**, componente `mod_edukorsplayer`. O Moodle proíbe underscores em nomes de módulos de atividade; por isso `edukors_player`, proposto no plano, não seria reconhecido. O nome exibido é **Edukors Graph**.

## Instalar e testar

1. Em um **Moodle de teste 5.0.7+**, abra Administração do site → Plugins → Instalar plugins e envie o [ZIP 0.1.2](dist/mod_edukorsplayer-0.1.2.zip) (caminho no repositório: `plugin/dist/mod_edukorsplayer-0.1.2.zip`).
2. Confirme a instalação e abra as configurações de Edukors Graph nos módulos de atividade.
3. Configure a chave OpenRouter, o identificador do modelo de geração e, se usar `score`, `choice` ou `noul`, um modelo versionado da API **Decisions**. Modelos de chat não substituem modelos de julgamento. A chave fica na configuração do Moodle.
4. Abra o link **Biblioteca de EGF** nessa página. Carregue um dos arquivos em `samples/`.
5. Adicione uma atividade **Edukors Graph** ao curso, selecione o arquivo e informe `q1` ou `s1` como fonte da nota, conforme a tabela abaixo. A biblioteca mostra os IDs disponíveis.
6. Matricule um aluno e execute a atividade. Aguarde a indicação **Salvo no Moodle** antes de fechar. A nota será enviada ao concluir o último passo.

Instalação por arquivos: extraia a pasta `edukorsplayer` em `mod/` na raiz do Moodle 5.0.7 e execute o processo de atualização normal do Moodle. O ZIP contém uma única pasta raiz com esse nome.

| Arquivo | Fonte da nota | Uso |
| --- | --- | --- |
| `samples/moodle-quiz-offline.egf` | `q1` | Primeiro teste, sem chamadas de IA; “offline” aqui significa apenas ausência de IA, pois salvar exige Moodle online. |
| `samples/moodle-quiz-ai.egf` | `q1` | Conteúdo, resposta aberta, conteúdo gerado por IA e quiz. |
| `samples/moodle-score-ai.egf` | `s1` | Avaliação da resposta aberta por um modelo Decisions. |

No quiz, cada uma das duas questões vale 50 pontos. Uma resposta correta deve produzir nota 50 no livro de notas. Veja o roteiro completo em [docs/ACEITE.md](docs/ACEITE.md).

## Comportamento implementado

- Biblioteca administrativa: upload validado, lista de avisos e nós avaliativos, renomeação, substituição e exclusão com confirmação. Documentos armazenados pela File API do Moodle.
- Cópia fixa do EGF por atividade. Editar ou excluir o cadastro não altera atividades existentes; a fonte da nota também fica fixa. Para usar uma nova versão, crie outra atividade.
- Uma tentativa por aluno/atividade. Rascunhos de formulário e respostas parciais de quiz são salvos; o reinício é desabilitado. A base do Moodle prevalece sobre o armazenamento local em cada abertura.
- Avanços confirmados pelo servidor, revisões para detectar abas desatualizadas e locks por aluno/atividade. Falhas de salvamento permanecem visíveis e não confirmam o avanço.
- Prompts, rubricas e chave ficam no servidor. Geração e julgamentos ficam persistidos, com cache de geração por nó e de julgamento por visita. Há limites de chamadas por aluno/hora e por site/24 horas, incluindo falhas.
- Nota de quiz recalculada a partir das opções respondidas; nota de `score` derivada do julgamento salvo. A nota enviada pelo navegador é ignorada. O servidor valida o percurso e exige a passagem pelo nó avaliativo escolhido.
- Nota de 0 a 100 via `grade_update`, reaproveitando o mesmo item/usuário. A conclusão é persistida antes do envio; reabrir tenta reenviar uma nota cujo envio falhou.
- Identidade, matrícula, disponibilidade da atividade e permissões via Moodle; APIs exigem sessão e `sesskey`. Não existem catálogo público, map, JSON público ou LTI.
- Provider de privacidade para exportar e apagar os registros pessoais; documentação do envio de respostas pertinentes ao OpenRouter.

## Verificação local

Execute os comandos a partir de `plugin/` (`cd plugin` na raiz do repositório). PHP CLI, Node.js e Python 3 são suficientes para os testes sem navegador e para empacotar:

```sh
php tests/domain.php
php tests/runtime.php
node tests/javascript.mjs
python3 scripts/package.py
```

Os testes de domínio usam o código real de validação, transição e nota. Os testes de runtime usam substitutos de banco e Gradebook; os de JavaScript usam o código real do bridge e classes do player em um contexto simulado. **Esses testes não substituem a instalação no Moodle.**

Teste automatizado adicional em Chromium, com persistência simulada e validação PHP real:

```sh
npm install
npx playwright install chromium
npm run test:browser
```

Teste de integração com banco, File API e Gradebook reais, depois de preparar o PHPUnit no Moodle de teste e instalar o plugin:

```sh
vendor/bin/phpunit mod/edukorsplayer/tests/integration_test.php
```

Veja [docs/VALIDACAO.md](docs/VALIDACAO.md) para o histórico de validação e as pendências.

## Limites desta prova de conceito

Backup/restauração, duplicação de atividades por backup, múltiplas tentativas, LTI, editor e relatórios avançados não foram implementados. O indicador de conclusão da tentativa e a nota são mantidos pelo plugin; não há regra personalizada de conclusão automática do Moodle além dos mecanismos padrões disponíveis para a atividade.

O player mantém o gabarito dos quizzes no documento entregue ao navegador para apresentar feedback imediato, como o player de origem. Recalcular a nota no servidor impede o envio de uma nota arbitrária, mas não torna esse player adequado a uma prova cujo gabarito precise ser secreto.

EGF pode conter HTML executável nas áreas isoladas do player. Por isso apenas administradores gerenciam a biblioteca. Prompts podem incluir respostas pessoais do aluno; somente os valores usados no conteúdo autoral são enviados ao OpenRouter, sem inclusão automática de nome ou e-mail.

A geração usa `https://openrouter.ai/api/v1/chat/completions`; o julgamento usa `https://openrouter.ai/api/alpha/decisions`. A geração por chamada real ao OpenRouter foi validada com o EGF de quiz+IA. A avaliação `score` pela API Decisions também foi testada. Para LaTeX, o player pode carregar KaTeX da CDN original.

## Origem e manutenção

`docs/upstream.json` registra os hashes da base de origem usada na POC; são uma referência histórica, não uma sincronização automática. As fontes compartilhadas ficam agora em `../player/` e `../schema/`. O plugin mantém cópias adaptadas em `edukorsplayer/vendor/edukors/` e `edukorsplayer/assets/` para que a instalação continue autossuficiente. Alterações no player, no validador, nas funções de IA ou no schema devem ser avaliadas também no plugin; não sobrescreva as adaptações PHP de namespace e acesso Moodle. O player recebeu hooks limitados por `scripts/patch-player.py`, que falha se os pontos esperados mudarem. Para atualizar o player a partir de uma cópia explícita do original:

```sh
python3 scripts/patch-player.py ../player/assets/course_player.html edukorsplayer/assets/course_player.html
```

O plugin instalado não consulta caminhos absolutos externos. Consulte [edukorsplayer/THIRD_PARTY.md](edukorsplayer/THIRD_PARTY.md) para licenças e adaptações.

Referências técnicas: [módulos de atividade Moodle 5.0](https://moodledev.io/docs/5.0/apis/plugintypes/mod), [restrição do nome interno no Moodle](https://github.com/moodle/moodle/blob/MOODLE_500_STABLE/lib/classes/component.php), [API Decisions do OpenRouter](https://openrouter.ai/blog/tutorials/how-to-use-jev/).

## Estrutura no repositório

| Caminho relativo a `plugin/` | Conteúdo |
| --- | --- |
| `edukorsplayer/` | Módulo instalado em `mod/edukorsplayer` no Moodle. |
| `dist/` | ZIP instalável e seu SHA-256. |
| `samples/` | Oito exemplos da base original e três exemplos de integração Moodle. |
| `scripts/` | Empacotamento, adaptação do player e teste em navegador. |
| `tests/` | Testes locais e substitutos das APIs Moodle. |
| `docs/` | Roteiro de aceite, histórico de validação e hashes da base original. |

A pasta `plugin/` inteira não deve ser copiada para `mod/`: instale o ZIP ou apenas `edukorsplayer/`. A migração para este repositório não muda o componente, as tabelas ou a versão instalada e não exige migração de dados no Moodle.

## Licenças

A integração Moodle é licenciada sob **GPL-3.0-or-later**, conforme [COPYING.txt](edukorsplayer/COPYING.txt). As partes reaproveitadas do Edukors Graph preservam a licença **MIT**, disponível em [vendor/edukors/LICENSE.md](edukorsplayer/vendor/edukors/LICENSE.md). Veja os créditos e as adaptações em [THIRD_PARTY.md](edukorsplayer/THIRD_PARTY.md).

## Próximos passos recomendados

- Implementar backup e restauração antes de depender da duplicação e da portabilidade de atividades Moodle.
- Executar o PHPUnit em um Moodle de teste real, incluindo File API, Gradebook e exportação/exclusão de dados pessoais, além do teste Chromium existente.
- Automatizar os testes e a conferência dos hashes de origem em CI, revisando explicitamente divergências das cópias adaptadas.
- Ampliar a matriz de versões Moodle somente após testes de instalação, atualização e uso em cada versão.
