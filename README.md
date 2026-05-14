# Mautic CF7

> Plugin gratuito do WordPress para integrar os formulários do **Contact Form 7** com o **Mautic**.

Cada vez que um formulário do CF7 é enviado, este plugin replica os dados — junto com parâmetros UTM, IP do visitante e o ID do formulário Mautic — para o endpoint `/form/submit` da sua instância do Mautic. Sem APIs externas, sem chave de licença, sem cadastro.

---

## Por que usar

- **Zero custo.** Sem mensalidades, sem limite de envios.
- **Sem dependência de Elementor.** Funciona com o Contact Form 7, que é leve e gratuito.
- **Configuração por formulário.** Cada formulário do CF7 pode apontar para um Mautic / Form ID diferente.
- **UTMs nativos.** Os parâmetros `utm_source`, `utm_medium`, `utm_campaign`, `utm_content` e `utm_term` são repassados automaticamente quando existem como campos do formulário.
- **Não bloqueia o usuário.** Se o Mautic estiver lento ou fora do ar, o formulário CF7 ainda completa o envio normalmente.

---

## Requisitos

| Componente        | Versão mínima |
|-------------------|---------------|
| WordPress         | 5.0           |
| PHP               | 7.3           |
| Contact Form 7    | 5.0           |
| Mautic            | 3.x ou 4.x    |

---

## Instalação

### Opção 1 — Baixar o ZIP

1. Baixe este repositório como ZIP: **Code → Download ZIP**.
2. Renomeie o arquivo para `mautic-cf7.zip`.
3. No WordPress, vá em **Plugins → Adicionar Novo → Enviar Plugin** e selecione o ZIP.
4. Ative o plugin.

### Opção 2 — Via FTP / SSH

```bash
cd wp-content/plugins
git clone https://github.com/LPecanha/mautic-cf7.git
```

Depois ative em **Plugins → Plugins Instalados**.

---

## Configuração

### 1. Crie o formulário no Mautic

No Mautic, vá em **Components → Forms → New** e crie um formulário do tipo **Campaign Form** (ou Standalone). Anote:

- O **ID** do formulário (aparece na URL: `/s/forms/view/42` → ID é `42`).
- Os **aliases** de cada campo (na aba *Fields*, clique no campo → o alias é o nome técnico, ex.: `email`, `first_name`).

### 2. Crie o formulário no Contact Form 7

Os `name` das tags do CF7 precisam **bater exatamente** com os aliases do Mautic. Exemplo:

```text
<label> Nome
  [text* first_name] </label>

<label> E-mail
  [email* email] </label>

<label> Telefone
  [tel telefone] </label>

[submit "Enviar"]
```

> ⚠️ Se o alias no Mautic é `first_name`, a tag no CF7 precisa ser `[text* first_name]`, **não** `[text* nome]`.

### 3. Conecte o formulário ao Mautic

No editor do formulário CF7, clique na aba **Mautic** (adicionada pelo plugin):

| Campo              | O que preencher                                                            |
|--------------------|-----------------------------------------------------------------------------|
| **Mautic Form URL**| URL base da sua instância (ex.: `https://mautic.suaempresa.com`). Sem `/s/` no final. |
| **Mautic Form ID** | Número do formulário Mautic (ex.: `42`).                                   |

Salve o formulário. Pronto — todos os envios deste formulário CF7 vão pro Mautic.

---

## Repassando UTMs

Se você usa campanhas com UTM (Google Ads, Facebook, e-mail marketing etc.), adicione campos ocultos no CF7 e popule via JavaScript a partir da query string:

```text
[hidden utm_source]
[hidden utm_medium]
[hidden utm_campaign]
[hidden utm_content]
[hidden utm_term]
```

Os parâmetros são automaticamente anexados na chamada ao Mautic quando estiverem presentes.

> Para popular os hidden fields a partir da URL, você pode usar o plugin **Contact Form 7 Dynamic Text Extension** ou um snippet JS simples.

---

## Como funciona por baixo do capô

1. Você ativa o plugin → ele adiciona um painel **Mautic** no editor do CF7 (via filtro `wpcf7_editor_panels`).
2. Você preenche URL + Form ID → salvos como `post_meta` no formulário CF7 (`_mautic_cf7_url` e `_mautic_cf7_form_id`).
3. Visitante envia o formulário → o CF7 valida, dispara a ação `wpcf7_before_send_mail`.
4. O plugin escuta essa ação, lê os campos via `WPCF7_Submission::get_posted_data()` e faz um `POST` para:

```text
{mautic_url}/form/submit?formId={id}&utm_source=...&utm_medium=...
```

Corpo da requisição:

```php
[
    'mauticform' => [
        'formId'     => '42',
        'first_name' => 'João',
        'email'      => 'joao@exemplo.com',
        // ... demais campos
    ]
]
```

Headers `Client-Ip` e `X-Forwarded-For` são enviados com o IP do visitante para preservar o tracking de geolocalização no Mautic.

---

## Resolução de problemas

**Os envios não aparecem no Mautic.**
- Verifique se o **Form ID** corresponde mesmo ao formulário Mautic que você está olhando.
- Confirme que a **URL do Mautic** está correta e acessível pela internet (não pode ser `localhost` se o WordPress estiver em outro servidor).
- Acesse `{mautic_url}/form/submit?formId=X` direto no navegador — deve retornar a página do formulário Mautic. Se der 404, o formulário não existe ou está despublicado.

**Os envios chegam mas os campos estão vazios.**
- Os `name` das tags do CF7 precisam casar com os **aliases** dos campos no Mautic, e não com os "labels" exibidos.
- Cuidado com letras maiúsculas/minúsculas e hifens vs. underscores.

**O formulário CF7 fica "rodando" antes de mostrar a mensagem de sucesso.**
- Significa que o Mautic está lento ou inacessível. Verifique a latência de rede entre o WordPress e o Mautic.
- Por padrão a chamada ao Mautic é síncrona (espera resposta). Se você quiser desacoplar, edite [`includes/integrations/Mautic_CF7_Integration.php`](includes/integrations/Mautic_CF7_Integration.php) e adicione `'blocking' => false` e `'timeout' => 4` aos argumentos do `wp_remote_post()`.

**Mensagem `"Mautic CF7 requer Contact Form 7 instalado e ativado"`.**
- Instale e ative o Contact Form 7. O plugin só funciona com ele.

---

## Segurança

- O painel admin usa `nonce` (`mautic_cf7_save_settings`) para proteger contra CSRF.
- Todos os outputs no admin são escapados (`esc_attr`, `esc_html__`).
- Inputs passam por `esc_url_raw` e `sanitize_text_field` antes do `update_post_meta`.
- O plugin **não** armazena dados de submissão localmente — só repassa para o Mautic.

---

## Licença

[GPLv3](https://www.gnu.org/licenses/gpl-3.0.html)

---

## Autor

Desenvolvido por **[Lucas Peçanha](https://github.com/LPecanha)**.

Issues, sugestões e PRs são bem-vindos: [github.com/LPecanha/mautic-cf7/issues](https://github.com/LPecanha/mautic-cf7/issues).
