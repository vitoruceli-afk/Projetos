# Consulta de Milhas (Seats.aero)

Aplicação PHP + MySQL para consultar disponibilidade de passagens com milhas usando a
[Seats.aero Partner API](https://developers.seats.aero/reference/getting-started-p).
Mostra os resultados **agrupados por companhia aérea**, com o valor **em milhas e em dinheiro (R$)**.

## Requisitos

- PHP 8.2+ (alvo 8.5+) com as extensões `curl`, `pdo_mysql`, `mbstring`
- MySQL 5.7+ ou MariaDB 10.2+
- Chave da API Seats.aero (plano Pro: [seats.aero/settings](https://seats.aero/settings), aba **API**). Sem chave, a aplicação funciona em **modo demonstração**, com dados fictícios.

## Instalação

```bash
mysql -u root < sql/schema.sql
mysql -u root --default-character-set=utf8mb4 < sql/seed.sql
cp config.local.example.php config.local.php   # preencha SEATS_API_KEY
```

Acesse `http://localhost/milhas/`.

## Funcionalidades

| Recurso | Detalhe |
|---|---|
| Origem/destino IATA | Autocompletar por código, cidade ou nome do aeroporto. Aceita vários códigos (`GRU,CGH,VCP`) |
| Ida e volta | Faz a busca de volta (destino → origem) e mostra em abas |
| Datas flexíveis | ± 1, 3, 7 ou 15 dias, com faixa de "menor preço por dia" |
| Agrupado por companhia | Uma seção por companhia aérea. Itinerários com mais de uma companhia ficam em grupos de "conexão entre companhias" |
| Milhas e dinheiro | Milhas + taxas (na moeda original e em R$) + **total estimado em R$** |
| Filtros | Cabine, passageiros (1–9), só voos diretos, programas de milhagem; ordenação por valor, milhas, horário ou duração |
| Detalhes | Itinerário trecho a trecho (voo, aeronave, classe tarifária, conexões) e **links de reserva** de cada programa |
| Favoritos e histórico | Rotas salvas e últimas pesquisas na lateral |
| Economia de cota | Cache das respostas no MySQL (1 h para pesquisas, 6 h para detalhes) e contador de chamadas do dia (limite de 1.000/dia) |
| Configurações | Valor do milheiro por programa, programas ativos, cotações (manual ou on-line via AwesomeAPI), limpeza do cache |

## Como o valor em dinheiro é calculado

A Seats.aero **não informa o preço da passagem paga**: ela informa quantas milhas o programa cobra
e as taxas em dinheiro (`TotalTaxes`, em centavos). Por isso:

```
valor das milhas (R$) = milhas ÷ 1.000 × valor do milheiro do programa
taxas (R$)            = taxas × cotação da moeda
total estimado (R$)   = valor das milhas + taxas
```

O valor do milheiro de cada programa vem pré-preenchido com uma **estimativa** e deve ser ajustado em
*Configurações* para o que você realmente paga (compra ou transferência de pontos). Alguns programas
(Qatar, Turkish, Singapore) não informam taxas. Nesses casos a coluna mostra "não informadas".

## Observações sobre a API

- A Cached Search retorna dados **em cache** da Seats.aero, que podem estar desatualizados. Confirme no programa antes de transferir pontos.
- Os horários vêm no fuso local de cada aeroporto.
- A Live Search (tempo real) só está disponível para contas comerciais e não é usada aqui.
- Uso comercial da API requer acordo com a Seats.aero (ver termos).

## Estrutura

```
config.php               configuração (padrões) + autoload
config.local.php         segredos (não versionado)
index.php                tela de pesquisa
configuracoes.php        milheiro, cotações, cache e uso da API
api/buscar.php           pesquisa (Cached Search) → ofertas agrupadas
api/viagem.php           detalhes + links de reserva (Get Trips)
api/aeroportos.php       autocompletar IATA
api/favoritos.php        favoritos e histórico
src/SeatsAeroClient.php  cliente HTTP com cache, paginação e controle de cota
src/Ofertas.php          normalização, cálculo em R$ e agrupamento por companhia
src/Demo.php             dados fictícios do modo demonstração
sql/schema.sql, seed.sql banco e dados iniciais (aeroportos, companhias, programas, cotações)
```
