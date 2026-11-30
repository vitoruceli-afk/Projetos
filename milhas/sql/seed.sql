-- Dados iniciais. Pode ser rodado de novo sem duplicar (INSERT ... ON DUPLICATE KEY UPDATE).
USE milhas;

-- ---------------------------------------------------------------------------
-- Programas de milhagem suportados pela Seats.aero (identificador = "source").
-- valor_milheiro: estimativa em R$ por 1.000 pontos (custo médio de compra/transferência
-- no mercado brasileiro). AJUSTE na tela "Configurações" conforme sua realidade.
-- tem_taxas = 0: a Seats.aero informa que o programa não fornece taxas.
-- ---------------------------------------------------------------------------
INSERT INTO programas (source, nome, valor_milheiro, tem_taxas) VALUES
('smiles',         'GOL Smiles',                       16.00, 1),
('azul',           'Azul Fidelidade (TudoAzul)',       15.00, 1),
('aeroplan',       'Air Canada Aeroplan',              45.00, 1),
('united',         'United MileagePlus',               50.00, 1),
('american',       'American AAdvantage',              55.00, 1),
('delta',          'Delta SkyMiles',                   35.00, 1),
('alaska',         'Alaska Mileage Plan',              50.00, 1),
('flyingblue',     'Air France/KLM Flying Blue',       40.00, 1),
('virginatlantic', 'Virgin Atlantic Flying Club',      40.00, 1),
('aeromexico',     'Aeromexico Club Premier',          25.00, 1),
('etihad',         'Etihad Guest',                     35.00, 1),
('emirates',       'Emirates Skywards',                40.00, 1),
('qatar',          'Qatar Privilege Club',             40.00, 0),
('turkish',        'Turkish Miles&Smiles',             40.00, 0),
('singapore',      'Singapore KrisFlyer',              45.00, 0),
('lufthansa',      'Lufthansa Miles&More',             40.00, 1),
('eurobonus',      'SAS EuroBonus',                    40.00, 1),
('finnair',        'Finnair Plus',                     35.00, 1),
('velocity',       'Virgin Australia Velocity',        35.00, 1),
('qantas',         'Qantas Frequent Flyer',            40.00, 1),
('connectmiles',   'Copa ConnectMiles',                35.00, 1),
('jetblue',        'JetBlue TrueBlue',                 45.00, 1),
('ethiopian',      'Ethiopian ShebaMiles',             30.00, 1),
('saudia',         'Saudia AlFursan',                  30.00, 1),
('frontier',       'Frontier Miles',                   30.00, 1),
('spirit',         'Spirit Free Spirit',               30.00, 1)
ON DUPLICATE KEY UPDATE nome = VALUES(nome), tem_taxas = VALUES(tem_taxas);

-- Cotações iniciais aproximadas (atualize pelo botão "Atualizar cotações")
INSERT INTO cotacoes (moeda, valor_brl, atualizado_em) VALUES
('BRL', 1.000000, NOW()),
('USD', 5.400000, NOW()),
('EUR', 6.200000, NOW()),
('GBP', 7.200000, NOW()),
('CAD', 3.900000, NOW()),
('AUD', 3.550000, NOW()),
('MXN', 0.290000, NOW()),
('CHF', 6.600000, NOW()),
('JPY', 0.036000, NOW()),
('SGD', 4.150000, NOW()),
('AED', 1.470000, NOW()),
('QAR', 1.480000, NOW()),
('TRY', 0.140000, NOW()),
('SEK', 0.540000, NOW()),
('NOK', 0.510000, NOW()),
('DKK', 0.830000, NOW()),
('SAR', 1.440000, NOW())
ON DUPLICATE KEY UPDATE moeda = moeda;

-- ---------------------------------------------------------------------------
-- Companhias aéreas
-- ---------------------------------------------------------------------------
INSERT INTO companhias (iata, nome, alianca) VALUES
('G3','GOL',NULL),('AD','Azul',NULL),('LA','LATAM',NULL),('JJ','LATAM Brasil',NULL),
('2Z','Voepass',NULL),('O6','Avianca Brasil',NULL),
('AA','American Airlines','oneworld'),('BA','British Airways','oneworld'),('IB','Iberia','oneworld'),
('QR','Qatar Airways','oneworld'),('QF','Qantas','oneworld'),('CX','Cathay Pacific','oneworld'),
('JL','Japan Airlines','oneworld'),('AY','Finnair','oneworld'),('AS','Alaska Airlines','oneworld'),
('RJ','Royal Jordanian','oneworld'),('MH','Malaysia Airlines','oneworld'),('UL','SriLankan','oneworld'),
('AT','Royal Air Maroc','oneworld'),('FJ','Fiji Airways','oneworld'),('WY','Oman Air','oneworld'),
('UA','United Airlines','Star Alliance'),('AC','Air Canada','Star Alliance'),('LH','Lufthansa','Star Alliance'),
('LX','SWISS','Star Alliance'),('OS','Austrian','Star Alliance'),('SN','Brussels Airlines','Star Alliance'),
('TP','TAP Air Portugal','Star Alliance'),('TK','Turkish Airlines','Star Alliance'),('SQ','Singapore Airlines','Star Alliance'),
('NH','ANA','Star Alliance'),('OZ','Asiana','Star Alliance'),('CM','Copa Airlines','Star Alliance'),
('AV','Avianca','Star Alliance'),('ET','Ethiopian','Star Alliance'),('SA','South African','Star Alliance'),
('MS','EgyptAir','Star Alliance'),('LO','LOT Polish','Star Alliance'),('SK','SAS','SkyTeam'),
('A3','Aegean','Star Alliance'),('NZ','Air New Zealand','Star Alliance'),('TG','Thai Airways','Star Alliance'),
('CA','Air China','Star Alliance'),('BR','EVA Air','Star Alliance'),('AI','Air India','Star Alliance'),
('ZH','Shenzhen Airlines','Star Alliance'),('OU','Croatia Airlines','Star Alliance'),
('DL','Delta Air Lines','SkyTeam'),('AF','Air France','SkyTeam'),('KL','KLM','SkyTeam'),
('AM','Aeroméxico','SkyTeam'),('AR','Aerolíneas Argentinas','SkyTeam'),('KE','Korean Air','SkyTeam'),
('VS','Virgin Atlantic','SkyTeam'),('SV','Saudia','SkyTeam'),('MU','China Eastern','SkyTeam'),
('CI','China Airlines','SkyTeam'),('VN','Vietnam Airlines','SkyTeam'),('KQ','Kenya Airways','SkyTeam'),
('ME','Middle East Airlines','SkyTeam'),('UX','Air Europa','SkyTeam'),('GA','Garuda Indonesia','SkyTeam'),
('RO','TAROM','SkyTeam'),('MF','Xiamen Airlines','SkyTeam'),
('EK','Emirates',NULL),('EY','Etihad Airways',NULL),('VA','Virgin Australia',NULL),
('B6','JetBlue',NULL),('WN','Southwest',NULL),('F9','Frontier',NULL),('NK','Spirit',NULL),
('HA','Hawaiian Airlines',NULL),('WS','WestJet',NULL),('EI','Aer Lingus',NULL),
('VY','Vueling',NULL),('FR','Ryanair',NULL),('U2','easyJet',NULL),('H2','Sky Airline',NULL),
('JA','JetSMART',NULL),('DM','Arajet',NULL),('4M','LATAM Argentina',NULL),('XL','LATAM Equador',NULL),
('LP','LATAM Peru',NULL),('LU','LATAM Chile Express',NULL),('PZ','LATAM Paraguai',NULL),
('Y4','Volaris',NULL),('4O','Interjet',NULL),('PR','Philippine Airlines',NULL),
('HU','Hainan Airlines',NULL),('VJ','VietJet',NULL),('5J','Cebu Pacific',NULL),
('MK','Air Mauritius',NULL),('TU','Tunisair',NULL),('PG','Bangkok Airways',NULL),('HO','Juneyao Air','Star Alliance'),
('WB','RwandAir',NULL),('KM','KM Malta Airlines',NULL),('LG','Luxair',NULL),('EW','Eurowings',NULL),
('DE','Condor',NULL),('XQ','SunExpress',NULL),('PC','Pegasus',NULL),('G9','Air Arabia',NULL),
('FZ','flydubai',NULL),('GF','Gulf Air',NULL),('KU','Kuwait Airways',NULL),('PS','Ukraine Intl',NULL)
ON DUPLICATE KEY UPDATE nome = VALUES(nome), alianca = VALUES(alianca);

-- ---------------------------------------------------------------------------
-- Aeroportos (principais nacionais e internacionais)
-- ---------------------------------------------------------------------------
INSERT INTO aeroportos (iata, nome, cidade, pais) VALUES
-- Brasil
('GRU','Guarulhos Intl','São Paulo','BR'),('CGH','Congonhas','São Paulo','BR'),('VCP','Viracopos','Campinas','BR'),
('GIG','Galeão Intl','Rio de Janeiro','BR'),('SDU','Santos Dumont','Rio de Janeiro','BR'),
('BSB','Brasília Intl','Brasília','BR'),('CNF','Confins Intl','Belo Horizonte','BR'),('PLU','Pampulha','Belo Horizonte','BR'),
('VIX','Eurico de Aguiar Salles','Vitória','BR'),('SSA','Salvador Intl','Salvador','BR'),('REC','Guararapes','Recife','BR'),
('FOR','Pinto Martins','Fortaleza','BR'),('NAT','São Gonçalo do Amarante','Natal','BR'),('JPA','Castro Pinto','João Pessoa','BR'),
('MCZ','Zumbi dos Palmares','Maceió','BR'),('AJU','Santa Maria','Aracaju','BR'),('THE','Teresina','Teresina','BR'),
('SLZ','Marechal Cunha Machado','São Luís','BR'),('BEL','Val de Cans','Belém','BR'),('MAO','Eduardo Gomes','Manaus','BR'),
('POA','Salgado Filho','Porto Alegre','BR'),('FLN','Hercílio Luz','Florianópolis','BR'),('CWB','Afonso Pena','Curitiba','BR'),
('NVT','Navegantes','Navegantes','BR'),('IGU','Cataratas','Foz do Iguaçu','BR'),('LDB','Londrina','Londrina','BR'),
('MGF','Maringá','Maringá','BR'),('JOI','Joinville','Joinville','BR'),('CXJ','Caxias do Sul','Caxias do Sul','BR'),
('GYN','Santa Genoveva','Goiânia','BR'),('CGB','Marechal Rondon','Cuiabá','BR'),('CGR','Campo Grande','Campo Grande','BR'),
('PMW','Palmas','Palmas','BR'),('PVH','Porto Velho','Porto Velho','BR'),('RBR','Rio Branco','Rio Branco','BR'),
('MCP','Macapá','Macapá','BR'),('BVB','Boa Vista','Boa Vista','BR'),('STM','Santarém','Santarém','BR'),
('UDI','Uberlândia','Uberlândia','BR'),('RAO','Ribeirão Preto','Ribeirão Preto','BR'),('SJP','São José do Rio Preto','São José do Rio Preto','BR'),
('BPS','Porto Seguro','Porto Seguro','BR'),('IOS','Ilhéus','Ilhéus','BR'),('FEN','Fernando de Noronha','Fernando de Noronha','BR'),
('JDO','Juazeiro do Norte','Juazeiro do Norte','BR'),('PNZ','Petrolina','Petrolina','BR'),('IMP','Imperatriz','Imperatriz','BR'),
('MOC','Montes Claros','Montes Claros','BR'),('JJD','Jericoacoara','Jijoca de Jericoacoara','BR'),('CAC','Cascavel','Cascavel','BR'),
-- América do Sul
('EZE','Ministro Pistarini','Buenos Aires','AR'),('AEP','Aeroparque','Buenos Aires','AR'),('COR','Córdoba','Córdoba','AR'),
('MDZ','Mendoza','Mendoza','AR'),('BRC','Bariloche','Bariloche','AR'),('USH','Ushuaia','Ushuaia','AR'),
('SCL','Arturo Merino Benítez','Santiago','CL'),('LIM','Jorge Chávez','Lima','PE'),('CUZ','Cusco','Cusco','PE'),
('BOG','El Dorado','Bogotá','CO'),('MDE','José María Córdova','Medellín','CO'),('CTG','Cartagena','Cartagena','CO'),
('MVD','Carrasco','Montevidéu','UY'),('PDP','Punta del Este','Punta del Este','UY'),('ASU','Silvio Pettirossi','Assunção','PY'),
('UIO','Mariscal Sucre','Quito','EC'),('GYE','Guayaquil','Guayaquil','EC'),('VVI','Viru Viru','Santa Cruz','BO'),
('LPB','El Alto','La Paz','BO'),('CCS','Simón Bolívar','Caracas','VE'),
-- América Central e Caribe
('PTY','Tocumen','Cidade do Panamá','PA'),('SJO','Juan Santamaría','San José','CR'),('CUN','Cancún','Cancún','MX'),
('MEX','Benito Juárez','Cidade do México','MX'),('PUJ','Punta Cana','Punta Cana','DO'),('SDQ','Las Américas','Santo Domingo','DO'),
('HAV','José Martí','Havana','CU'),('AUA','Aruba','Oranjestad','AW'),('CUR','Curaçao','Willemstad','CW'),
('SJU','Luis Muñoz Marín','San Juan','PR'),('MBJ','Montego Bay','Montego Bay','JM'),('GDL','Guadalajara','Guadalajara','MX'),
-- América do Norte
('JFK','John F. Kennedy','Nova York','US'),('EWR','Newark Liberty','Nova York','US'),('LGA','LaGuardia','Nova York','US'),
('MIA','Miami Intl','Miami','US'),('FLL','Fort Lauderdale','Fort Lauderdale','US'),('MCO','Orlando Intl','Orlando','US'),
('ATL','Hartsfield-Jackson','Atlanta','US'),('IAH','George Bush','Houston','US'),('DFW','Dallas/Fort Worth','Dallas','US'),
('ORD',"O'Hare",'Chicago','US'),('LAX','Los Angeles Intl','Los Angeles','US'),('SFO','San Francisco Intl','São Francisco','US'),
('SEA','Seattle-Tacoma','Seattle','US'),('LAS','Harry Reid','Las Vegas','US'),('BOS','Logan','Boston','US'),
('IAD','Dulles','Washington','US'),('DCA','Reagan National','Washington','US'),('DEN','Denver Intl','Denver','US'),
('PHX','Sky Harbor','Phoenix','US'),('CLT','Charlotte Douglas','Charlotte','US'),('DTW','Detroit Metro','Detroit','US'),
('MSP','Minneapolis-St Paul','Minneapolis','US'),('PHL','Philadelphia Intl','Filadélfia','US'),('HNL','Daniel K. Inouye','Honolulu','US'),
('SAN','San Diego Intl','San Diego','US'),('TPA','Tampa Intl','Tampa','US'),('SLC','Salt Lake City','Salt Lake City','US'),
('YYZ','Toronto Pearson','Toronto','CA'),('YUL','Montréal-Trudeau','Montreal','CA'),('YVR','Vancouver Intl','Vancouver','CA'),
('YYC','Calgary Intl','Calgary','CA'),
-- Europa
('LIS','Humberto Delgado','Lisboa','PT'),('OPO','Francisco Sá Carneiro','Porto','PT'),('FAO','Faro','Faro','PT'),
('MAD','Barajas','Madri','ES'),('BCN','El Prat','Barcelona','ES'),('AGP','Málaga','Málaga','ES'),
('CDG','Charles de Gaulle','Paris','FR'),('ORY','Orly','Paris','FR'),('NCE','Nice Côte d''Azur','Nice','FR'),
('LHR','Heathrow','Londres','GB'),('LGW','Gatwick','Londres','GB'),('MAN','Manchester','Manchester','GB'),('EDI','Edimburgo','Edimburgo','GB'),
('FRA','Frankfurt','Frankfurt','DE'),('MUC','Munique','Munique','DE'),('BER','Berlim Brandenburg','Berlim','DE'),
('AMS','Schiphol','Amsterdã','NL'),('BRU','Bruxelas','Bruxelas','BE'),('ZRH','Zurique','Zurique','CH'),('GVA','Genebra','Genebra','CH'),
('VIE','Viena','Viena','AT'),('FCO','Fiumicino','Roma','IT'),('MXP','Malpensa','Milão','IT'),('VCE','Marco Polo','Veneza','IT'),
('ATH','Atenas','Atenas','GR'),('IST','Istambul','Istambul','TR'),('SAW','Sabiha Gökçen','Istambul','TR'),
('CPH','Copenhague','Copenhague','DK'),('ARN','Arlanda','Estocolmo','SE'),('OSL','Gardermoen','Oslo','NO'),
('HEL','Helsinque','Helsinque','FI'),('DUB','Dublin','Dublin','IE'),('WAW','Chopin','Varsóvia','PL'),
('PRG','Václav Havel','Praga','CZ'),('BUD','Budapeste','Budapeste','HU'),('KEF','Keflavík','Reykjavík','IS'),
-- Oriente Médio e África
('DXB','Dubai Intl','Dubai','AE'),('AUH','Zayed Intl','Abu Dhabi','AE'),('DOH','Hamad Intl','Doha','QA'),
('RUH','King Khalid','Riad','SA'),('JED','King Abdulaziz','Jidá','SA'),('TLV','Ben Gurion','Tel Aviv','IL'),
('AMM','Queen Alia','Amã','JO'),('CAI','Cairo Intl','Cairo','EG'),('ADD','Bole Intl','Adis Abeba','ET'),
('JNB','O. R. Tambo','Joanesburgo','ZA'),('CPT','Cidade do Cabo','Cidade do Cabo','ZA'),('CMN','Mohammed V','Casablanca','MA'),
('LAD','Luanda','Luanda','AO'),('NBO','Jomo Kenyatta','Nairóbi','KE'),('MRU','Maurício','Port Louis','MU'),
-- Ásia e Oceania
('NRT','Narita','Tóquio','JP'),('HND','Haneda','Tóquio','JP'),('KIX','Kansai','Osaka','JP'),
('ICN','Incheon','Seul','KR'),('PEK','Capital Intl','Pequim','CN'),('PVG','Pudong','Xangai','CN'),
('HKG','Hong Kong Intl','Hong Kong','HK'),('TPE','Taoyuan','Taipé','TW'),('SIN','Changi','Singapura','SG'),
('BKK','Suvarnabhumi','Bangkok','TH'),('HKT','Phuket','Phuket','TH'),('KUL','Kuala Lumpur','Kuala Lumpur','MY'),
('DPS','Ngurah Rai','Bali','ID'),('CGK','Soekarno-Hatta','Jacarta','ID'),('MNL','Ninoy Aquino','Manila','PH'),
('SGN','Tan Son Nhat','Ho Chi Minh','VN'),('HAN','Noi Bai','Hanói','VN'),('DEL','Indira Gandhi','Nova Délhi','IN'),
('BOM','Chhatrapati Shivaji','Mumbai','IN'),('MLE','Velana','Malé','MV'),('CMB','Bandaranaike','Colombo','LK'),
('SYD','Kingsford Smith','Sydney','AU'),('MEL','Tullamarine','Melbourne','AU'),('BNE','Brisbane','Brisbane','AU'),
('PER','Perth','Perth','AU'),('AKL','Auckland','Auckland','NZ'),('PPT','Faa''a','Papeete','PF'),('NAN','Nadi','Nadi','FJ')
ON DUPLICATE KEY UPDATE nome = VALUES(nome), cidade = VALUES(cidade), pais = VALUES(pais);
