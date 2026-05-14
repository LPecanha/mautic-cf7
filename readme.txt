=== Mautic CF7 ===
Contributors: lpecanha
Plugin URI: https://github.com/LPecanha/mautic-cf7
Tags: contact-form-7, cf7, mautic, integration
Requires at least: 5.0
Tested up to: 6.4
Requires PHP: 7.3
Stable tag: 1.0.0
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Integra os formulários do Contact Form 7 com o Mautic de forma gratuita.

== Description ==

Adiciona um painel "Mautic" no editor de cada formulário do Contact Form 7 com dois campos:

* **Mautic Form URL** — URL base da sua instalação Mautic (ex.: https://mautic.suaempresa.com).
* **Mautic Form ID**  — ID numérico do formulário no Mautic.

Quando o formulário CF7 é enviado e passa nas validações, o plugin replica os campos
para o endpoint `/form/submit?formId=...` do Mautic, encaminhando também os parâmetros
UTM (`utm_source`, `utm_medium`, `utm_campaign`, `utm_content`, `utm_term`) caso estejam
presentes como campos do formulário.

== Installation ==

= Requisitos mínimos =

* WordPress 5.0 ou superior
* PHP 7.3 ou superior
* Contact Form 7 5.0 ou superior

= Instalação =

1. Copie a pasta `mautic-cf7` para `wp-content/plugins/`.
2. Ative o plugin em **Plugins → Plugins Instalados**.
3. Edite um formulário em **Contato → Formulários de Contato** e abra a aba **Mautic**.
4. Informe a URL do Mautic e o ID do formulário Mautic. Salve.

== Mapeamento de campos ==

Os `name` dos campos no shortcode CF7 (ex.: `[text* nome]`, `[email* email]`) precisam
bater com os **aliases** dos campos no formulário Mautic. Para UTMs, use campos ocultos
no CF7 com os `name` `utm_source`, `utm_medium`, `utm_campaign`, `utm_content`, `utm_term`.
