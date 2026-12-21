(() => {
  'use strict';

  const trees = {
    Blood:'Sangre',Frost:'Escarcha',Unholy:'Profano',
    Balance:'Equilibrio','Feral Combat':'Combate feral',Restoration:'Restauración',
    'Beast Mastery':'Bestias',Marksmanship:'Puntería',Survival:'Supervivencia',
    Arcane:'Arcano',Fire:'Fuego',Holy:'Sagrado',Protection:'Protección',
    Retribution:'Reprensión',Discipline:'Disciplina',Shadow:'Sombra',
    Assassination:'Asesinato',Combat:'Combate',Subtlety:'Sutileza',
    Elemental:'Elemental',Enhancement:'Mejora',Affliction:'Aflicción',
    Demonology:'Demonología',Destruction:'Destrucción',Arms:'Armas',Fury:'Furia'
  };

  const names = {
    'improved heroic strike':'Golpe heroico mejorado',
    'deflection':'Desvío','improved rend':'Desgarrar mejorado',
    'improved charge':'Cargar mejorado','iron will':'Voluntad de hierro',
    'tactical mastery':'Maestría táctica','improved overpower':'Abrumar mejorado',
    'anger management':'Control de inquina','impale':'Empalar',
    'deep wounds':'Heridas profundas',
    'two-handed weapon specialization':'Especialización en armas de dos manos',
    'taste for blood':'Gusto por la sangre',
    'poleaxe specialization':'Especialización en hachas y armas de asta',
    'sweeping strikes':'Golpes de barrido','mace specialization':'Especialización en mazas',
    'sword specialization':'Especialización en espadas','weapon mastery':'Maestría en armas',
    'improved hamstring':'Seccionar mejorado','trauma':'Trauma','second wind':'Segundo aliento',
    'mortal strike':'Golpe mortal','strength of arms':'Fuerza de armas','improved slam':'Embate mejorado',
    'juggernaut':'Fuerza irresistible','improved mortal strike':'Golpe mortal mejorado',
    'unrelenting assault':'Asalto inexorable','sudden death':'Muerte súbita',
    'endless rage':'Ira interminable','blood frenzy':'Frenesí sangriento',
    'wrecking crew':'Equipo de demolición','bladestorm':'Filotormenta',
    'armored to the teeth':'Armado hasta los dientes','booming voice':'Voz retumbante',
    'cruelty':'Crueldad','improved demoralizing shout':'Grito desmoralizador mejorado',
    'unbridled wrath':'Cólera desbocada','improved cleave':'Rajar mejorado',
    'piercing howl':'Aullido perforador','blood craze':'Manía sangrienta',
    'commanding presence':'Presencia de orden','dual wield specialization':'Especialización en doble empuñadura',
    'improved execute':'Ejecutar mejorado','enrage':'Enfurecer','precision':'Precisión',
    'death wish':'Deseo de muerte','improved intercept':'Interceptar mejorado',
    'improved berserker rage':'Ira rabiosa mejorada','flurry':'Aluvión',
    'intensify rage':'Intensificar ira','bloodthirst':'Sed de sangre',
    'improved whirlwind':'Torbellino mejorado','furious attacks':'Ataques furiosos',
    'improved berserker stance':'Actitud rabiosa mejorada','heroic fury':'Furia heroica',
    'rampage':'Desenfreno','bloodsurge':'Oleada de sangre','unending fury':'Furia interminable',
    "titan's grip":'Empuñadura de titán','improved bloodrage':'Ira sangrienta mejorada',
    'shield specialization':'Especialización en escudos',
    'improved thunder clap':'Atronar mejorado','incite':'Incitar','anticipation':'Anticipación',
    'last stand':'Última carga','improved revenge':'Revancha mejorada',
    'shield mastery':'Maestría con escudos','toughness':'Entereza',
    'improved spell reflection':'Reflejo de hechizos mejorado','improved disarm':'Desarmar mejorado',
    'puncture':'Punción','improved disciplines':'Disciplinas mejoradas',
    'concussion blow':'Golpe de conmoción','gag order':'Orden de mordaza',
    'one-handed weapon specialization':'Especialización en armas de una mano',
    'improved defensive stance':'Actitud defensiva mejorada','vigilance':'Vigilancia',
    'focused rage':'Ira enfocada','vitality':'Vitalidad','safeguard':'Salvaguarda',
    'warbringer':'Belisario','devastate':'Devastar','critical block':'Bloqueo crítico',
    'carnage':'Carnicería','abomination's might':'Poderío de la abominación',
    'rune mastery':'Maestría con runas','morbidity':'Morbilidad','unholy command':'Orden profano',
    'sword and board':'Espada y escudo','damage shield':'Escudo de daño','shockwave':'Ola de choque',
    'starlight wrath':'Cólera de la luz estelar','genesis':'Génesis','moonglow':'Brillo lunar',
    "nature's majesty":'Majestad de la naturaleza','improved moonfire':'Fuego lunar mejorado',
    'brambles':'Zarzas',"nature's splendor":'Esplendor de la naturaleza',
    "nature's grace":'Gracia de la naturaleza',"nature's reach":'Alcance de la naturaleza',
    'celestial focus':'Enfoque celestial','lunar guidance':'Guía lunar',
    'insect swarm':'Enjambre de insectos','dreamstate':'Estado onírico','moonfury':'Furia lunar',
    'balance of power':'Equilibrio de poder','typhoon':'Tifón','force of nature':'Fuerza de la naturaleza',
    'gale winds':'Vientos de vendaval','starfall':'Lluvia de estrellas',
    'improved aspect of the hawk':'Aspecto del halcón mejorado',
    'endurance training':'Adiestramiento en resistencia','focused fire':'Fuego enfocado',
    'improved aspect of the monkey':'Aspecto del mono mejorado',
    'improved mend pet':'Aliviar mascota mejorado','ferocity':'Ferocidad',
    'spirit bond':'Vínculo de espíritu','intimidation':'Intimidación',
    'bestial discipline':'Disciplina de bestias','animal handler':'Cuidador de animales',
    'ferocious inspiration':'Inspiración feroz','bestial wrath':'Cólera de las bestias',
    'the beast within':'La bestia interior',
    'arcane subtlety':'Sutileza Arcana','arcane focus':'Enfoque Arcano',
    'arcane stability':'Estabilidad Arcana','arcane fortitude':'Entereza Arcana',
    'improved counterspell':'Contrahechizo mejorado','arcane meditation':'Meditación Arcana',
    'presence of mind':'Presencia mental','arcane mind':'Mente Arcana',
    'prismatic cloak':'Manto prismático','arcane empowerment':'Potenciación Arcana',
    'arcane power':'Poder Arcano','missile barrage':'Tromba de misiles',
    'netherwind presence':'Presencia de Viento Abisal','incineration':'Incineración',
    'improved fireball':'Bola de fuego mejorada','ignite':'Ignición','burning soul':'Alma ardiente',
    'improved scorch':'Agostar mejorado','master of elements':'Maestro de los elementos',
    'playing with fire':'Jugar con fuego','critical mass':'Masa crítica','blast wave':'Ola explosiva',
    'blazing speed':'Velocidad llameante','fire power':'Poder de fuego',
    'pyromaniac':'Piromaníaco','combustion':'Combustión','molten fury':'Furia de arrabio',
    'empowered fire':'Fuego potenciado','hot streak':'Buena racha','burnout':'Agotamiento',
    'living bomb':'Bomba viva','frostbite':'Congelación','improved frostbolt':'Descarga de Escarcha mejorada',
    'ice floes':'Témpanos de hielo','ice shards':'Fragmentos de hielo','permafrost':'Permafrost',
    'piercing ice':'Hielo perforador','icy veins':'Venas heladas','cold snap':'Tromba de frío',
    'improved cone of cold':'Cono de frío mejorado','frozen core':'Núcleo congelado',
    'winter chill':'Escalofrío invernal','shatter':'Hielo astillado','deep freeze':'Congelación profunda',
    'healing light':'Luz de sanación','divine intellect':'Intelecto divino',
    'unbreakable spirit':'Espíritu inquebrantable','aura mastery':'Maestría en auras',
    'illumination':'Iluminación','improved lay on hands':'Imposición de manos mejorada',
    'improved concentration aura':'Aura de concentración mejorada',
    'improved blessing of wisdom':'Bendición de sabiduría mejorada',
    'blessed hands':'Manos benditas','purifying power':'Poder purificador','holy power':'Poder sagrado',
    "light's grace":'Gracia de Luz','holy shock':'Choque Sagrado','divine favor':'Favor divino',
    'holy guidance':'Guía Sagrada','divine illumination':'Iluminación divina','beacon of light':'Señal de la Luz',
    'unbreakable will':'Voluntad inquebrantable','twin disciplines':'Disciplinas gemelas',
    'silent resolve':'Resolución silenciosa','meditation':'Meditación','inner focus':'Enfoque interno',
    'mental agility':'Agilidad mental','improved inner fire':'Fuego interno mejorado',
    'mana burn':'Quemadura de maná','divine spirit':'Espíritu divino','focused power':'Poder enfocado',
    'force of will':'Fuerza de voluntad','power infusion':'Infusión de poder',
    'pain suppression':'Supresión de dolor','grace':'Gracia','borrowed time':'Tiempo prestado',
    'penance':'Penitencia','spirit tap':'Transfusión de espíritu',
    'improved spirit tap':'Transfusión de espíritu mejorada','blackout':'Desmayo',
    'shadow affinity':'Afinidad con las Sombras','shadow focus':'Enfoque de las Sombras',
    'improved psychic scream':'Grito psíquico mejorado','mind flay':'Atriturar la mente',
    'shadow reach':'Alcance de las Sombras','shadow weaving':'Tejido de las Sombras',
    'vampiric embrace':'Abrazo vampírico','vampiric touch':'Toque vampírico',
    'dispersion':'Dispersión','improved eviscerate':'Eviscerar mejorado',
    'remorseless attacks':'Ataques despiadados','malice':'Malicia','ruthlessness':'Despiadado',
    'blood spatter':'Salpicadura de sangre','puncturing wounds':'Heridas perforantes',
    'vigor':'Vigor','lethality':'Letalidad','vile poisons':'Veneno vil','improved poisons':'Venenos mejorados',
    'fleet footed':'Pies ligeros','improved kidney shot':'Golpe en los riñones mejorado',
    'quick recovery':'Recuperación rápida','seal fate':'Sellar destino','murder':'Asesinato',
    'deadly brew':'Cóctel mortal','overkill':'Exterminar','deadened nerves':'Nervios debilitados',
    'find weakness':'Encontrar debilidad','mutilate':'Mutilar','turn the tables':'Cambiar las tornas',
    'cut to the chase':'Ir al grano','hunger for blood':'Hambre de sangre','gouge':'Porrazo',
    'adrenaline rush':'Subidón de adrenalina','killing spree':'Aluvión de acero',
    'surprise attacks':'Ataques sorpresa','shadowstep':'Paso de las Sombras',
    'convection':'Convección','concussion':'Conmoción','call of flame':'Llamada de las llamas',
    'elemental devastation':'Devastación elemental','elemental fury':'Furia elemental',
    'storm, earth and fire':'Tormenta, tierra y fuego','elemental oath':'Juramento elemental',
    'lightning mastery':'Maestría de relámpagos','elemental mastery':'Maestría elemental',
    'thunderstorm':'Tormenta de truenos','enhancing totems':'Tótems de mejora',
    'shamanistic focus':'Enfoque chamánico','windfury weapon':'Arma Viento Furioso',
    'mental quickness':'Rapidez mental','unleashed rage':'Ira liberada','dual wield':'Doble empuñadura',
    'stormstrike':'Golpe de tormenta','lava lash':'Latigazo de lava','maelstrom weapon':'Arma vorágine',
    'feral spirit':'Espíritu feral','improved curse of agony':'Maldición de agonía mejorada',
    'suppression':'Supresión','improved corruption':'Corrupción mejorada',
    'improved curse of weakness':'Maldición de debilidad mejorada','improved drain soul':'Drenar alma mejorado',
    'improved life tap':'Transfusión de vida mejorada','soul siphon':'Succión de alma',
    'siphon life':'Succionar vida','shadow embrace':'Abrazo de las Sombras',
    'eradication':'Erradicación','contagion':'Contagio','dark pact':'Pacto oscuro',
    'everlasting affliction':'Aflicción eterna','haunt':'Poseer','metamorphosis':'Metamorfosis',
    'decimation':'Diezmación','demonic pact':'Pacto demoníaco','conflagrate':'Conflagrar',
    'shadowburn':'Quemadura de las Sombras','ruin':'Ruina','backlash':'Reacción violenta',
    'immolate':'Inmolar','emberstorm':'Tormenta de brasas','backdraft':'Contragolpe',
    'shadowfury':'Furia de las Sombras','chaos bolt':'Descarga de caos'
  };

  const abilities = {
    'heroic strike':'Golpe heroico','mortal strike':'Golpe mortal','bloodthirst':'Sed de sangre',
    'rend':'Desgarrar','charge':'Cargar','overpower':'Abrumar','execute':'Ejecutar',
    'cleave':'Rajar','hamstring':'Seccionar','whirlwind':'Torbellino','slam':'Embate',
    'revenge':'Revancha','thunder clap':'Atronar','demoralizing shout':'Grito desmoralizador',
    'battle shout':'Grito de batalla','commanding shout':'Grito de orden','shield slam':'Golpe con escudo',
    'shield wall':'Muro de escudo','retaliation':'Represalia','recklessness':'Temeridad',
    'intercept':'Interceptar','intervene':'Intervenir','disarm':'Desarmar','sunder armor':'Hender armadura',
    'devastate':'Devastar','concussion blow':'Golpe de conmoción','shield bash':'Azote de escudo',
    'heroic throw':'Lanzamiento heroico','wrath':'Cólera','starfire':'Fuego estelar',
    'moonfire':'Fuego lunar','starfall':'Lluvia de estrellas','healing touch':'Toque de sanación',
    'nourish':'Nutrir','regrowth':'Recrecimiento','rejuvenation':'Rejuvenecimiento',
    'flash of light':'Destello de Luz','holy light':'Luz Sagrada','holy shock':'Choque Sagrado',
    'seal of righteousness':'Sello de rectitud','seal of vengeance':'Sello de venganza',
    'seal of corruption':'Sello de Corrupción','judgement':'Sentencia','judgment':'Sentencia',
    'smite':'Punición','greater heal':'Sanación superior','circle of healing':'Círculo de sanación',
    'shadow word: pain':'Palabra de las Sombras: dolor','mind blast':'Explosión mental',
    'eviscerate':'Eviscerar','sinister strike':'Golpe siniestro','hemorrhage':'Hemorragia',
    'deadly poison':'Veneno mortal','lightning bolt':'Descarga de relámpagos',
    'chain lightning':'Cadena de relámpagos','lava burst':'Explosión de lava',
    'wind shear':'Corte de viento','curse of agony':'Maldición de agonía',
    'corruption':'Corrupción','seed of corruption':'Semilla de corrupción',
    'drain soul':'Drenar alma','fireball':'Bola de fuego','frostbolt':'Descarga de Escarcha',
    'arcane missiles':'Misiles Arcanos','arcane blast':'Explosión Arcana',
    'blood strike':'Golpe sangriento','scourge strike':'Golpe de la Plaga',
    'heart strike':'Golpe en el corazón','obliterate':'Asolar','rune strike':'Golpe con runa'
  };

  const terms = {
    'improved':'mejorado','specialization':'especialización','mastery':'maestría',
    'focus':'enfoque','focused':'enfocado','power':'poder','shield':'escudo',
    'healing':'sanación','weapon':'arma','weapons':'armas','master':'maestro',
    'nature':'naturaleza','elemental':'elemental','divine':'divino','shadow':'sombras',
    'strike':'golpe','strikes':'golpes','fire':'fuego','spirit':'espíritu','light':'luz',
    'fury':'furia','shot':'disparo','mind':'mente','reach':'alcance','empowered':'potenciado',
    'soul':'alma','death':'muerte','rage':'ira','holy':'sagrado','presence':'presencia',
    'ice':'hielo','cold':'frío','combat':'combate','wrath':'cólera','deflection':'desvío',
    'icy':'helado','frost':'escarcha','magic':'magia','earth':'tierra','feral':'feral',
    'attacks':'ataques','attack':'ataque','precision':'precisión','wild':'salvaje',
    'life':'vida','barrage':'tromba','blessing':'bendición','judgements':'sentencias',
    'guardian':'guardián','embrace':'abrazo','blade':'filo','rune':'runa','vengeance':'venganza',
    'vampiric':'vampírico','will':'voluntad','heart':'corazón','toughness':'entereza',
    'blast':'explosión','anticipation':'anticipación','unholy':'profano','frenzy':'frenesí',
    'grace':'gracia','swiftness':'celeridad','survival':'supervivencia','primal':'primordial',
    'aura':'aura','eye':'ojo','lightning':'relámpago','concentration':'concentración',
    'molten':'fundido','warding':'resguardo','spiritual':'espiritual','blessed':'bendito',
    'storm':'tormenta','mental':'mental','pain':'dolor','dual':'doble','wield':'empuñadura',
    'tidal':'mareal','curse':'maldición','fel':'vil','barrier':'barrera','armor':'armadura',
    'two':'dos','handed':'manos','mark':'marca','might':'poderío','touch':'toque',
    'nerves':'nervios','killing':'mortal','winter':'invierno','suppression':'supresión',
    'summon':'invocación','guidance':'guía','instinct':'instinto','savage':'salvaje',
    'instincts':'instintos','impact':'impacto','natural':'natural','pack':'manada',
    'wounds':'heridas','subtlety':'sutileza','living':'viviente','aspect':'aspecto',
    'reflexes':'reflejos','shots':'disparos','mortal':'mortal','piercing':'perforante',
    'tactics':'táctica','weakness':'debilidad','flame':'llama','pure':'puro','faith':'fe',
    'sanctified':'santificado','righteous':'recto','word':'palabra','mana':'maná',
    'shadows':'sombras','flurry':'aluvión','vitality':'vitalidad','totem':'tótem',
    'totems':'tótems','ancestral':'ancestral','dark':'oscuro','conviction':'convicción',
    'bloody':'sangriento','war':'guerra','sudden':'súbito','black':'negro','steel':'acero',
    'talons':'garras','chill':'escalofrío','endless':'interminable','unbreakable':'inquebrantable',
    'command':'orden','dead':'muerto','bone':'hueso','plague':'plaga','insect':'insecto',
    'swarm':'enjambre','moonkin':'lechúcico lunar','form':'forma','force':'fuerza',
    'winds':'vientos','ferocity':'ferocidad','aggression':'agresión','thick':'grueso',
    'hide':'piel','predatory':'depredador','charge':'carga','leader':'líder','mangle':'triturar',
    'shapeshifter':'cambiaformas','intensity':'intensidad','rejuvenation':'rejuvenecimiento',
    'gift':'don','tree':'árbol','hawk':'halcón','endurance':'resistencia','training':'adiestramiento',
    'pet':'mascota','unleashed':'liberado','bestial':'bestial','inspiration':'inspiración',
    'beast':'bestia','concussive':'conmocionante','aim':'puntería','hunter':'cazador',
    'rapid':'rápido','stings':'picaduras','expose':'exponer','fortitude':'entereza',
    'absorption':'absorción','attunement':'armonización','meditation':'meditación',
    'weak':'débil','potency':'potencia','empowerment':'potenciación','flows':'flujos',
    'burning':'ardiente','throwing':'lanzamiento','shields':'escudos','critical':'crítico',
    'wave':'ola','arctic':'ártico','frozen':'congelado','core':'núcleo','freeze':'congelar',
    'water':'agua','deep':'profundo','illumination':'iluminación','hands':'manos',
    'favor':'favor','sacred':'sagrado','infusion':'infusión','strength':'fuerza',
    'hammer':'martillo','justice':'justicia','expertise':'pericia','crusader':'cruzado',
    'seal':'sello','retribution':'reprensión','disciplines':'disciplinas','inner':'interno',
    'heal':'sanación','aegis':'égida','renew':'renovar','recovery':'recuperación',
    'searing':'abrasador','resilience':'resiliencia','psychic':'psíquico','shadowform':'forma de las Sombras',
    'poisons':'venenos','sinister':'siniestro','mace':'maza','dirty':'sucio','tricks':'trucos',
    'opponent':'adversario','experience':'experiencia','honor':'honor','combat':'combate',
    'improved':'mejorado','range':'alcance','duration':'duración','lasts':'dura',
    'stacks':'acumulaciones','stack':'acumular','dispelled':'disipado','suffered':'sufrido',
    'periodic':'periódico','aimed':'apuntado','burst':'estallido','drain':'drenar',
    'grants':'otorga','dealing':'infligiendo','dealt':'infligido','healed':'sanado',
    'healing':'sanación','damaging':'dañino','increasing':'aumentando','reduced':'reducido',
    'reducing':'reduciendo','equal':'igual','occur':'ocurrir','occurs':'ocurre',
    'instantly':'instantáneamente','gains':'obtiene','gain':'obtener','per':'por',
    'every':'cada','once':'una vez','does':'hace','their':'su','its':'su','which':'que',
    'into':'en','over':'durante','cannot':'no puede','not':'no','any':'cualquier',
    'than':'que','more':'más','less':'menos','other':'otro','other':'otro',
    'devastation':'devastación','thunder':'trueno','unrelenting':'inexorable','booming':'retumbante',
    'lava':'lava','knowledge':'conocimiento','shamanistic':'chamánico','howl':'aullido',
    'affliction':'aflicción','imp':'diablillo','bolt':'descarga','leech':'absorber',
    'heroic':'heroico','sword':'espada','berserker':'rabioso','stance':'actitud',
    'butchery':'carnicería','subversion':'subversión','bladed':'afilado','scent':'rastro',
    'vendetta':'venganza','veteran':'veterano','abomination':'abominación','bloodworms':'gusanos de sangre',
    'hysteria':'histeria','doom':'fatalidad','necropolis':'necrópolis','gorged':'saciado',
    'dancing':'danzante','runic':'rúnico','lichborne':'nacido del exánime','annihilation':'aniquilación',
    'machine':'máquina','grave':'tumba','frigid':'gélido','dreadplate':'placas aterradoras',
    'glacier':'glaciar','rot':'putrefacción','deathchill':'frío mortal','merciless':'despiadado',
    'rime':'escarcha','chilblains':'sabañones','hungering':'hambriento','acclimation':'Aclimatación',
    'guile':'astucia','gorefiend':'Alma de Cuernoatroz','tundra':'tundra','stalker':'acechador',
    'howling':'aullante','vicious':'vicioso','virulence':'virulencia','epidemic':'epidemia',
    'morbidity':'morbilidad','ravenous':'voraz','outbreak':'brote','necrosis':'necrosis',
    'corpse':'cadáver','explosion':'explosión','pale':'pálido','horse':'caballo','night':'noche',
    'blight':'añublo','impurity':'impureza','dirge':'canto fúnebre','desecration':'profanación',
    'reaping':'siega','ghouls':'necrófagos','desolation':'desolación','anti':'anti',
    'zone':'zona','ghoul':'necrófago','crypt':'cripta','fever':'fiebre','wandering':'errante',
    'ebon':'ébano','plaguebringer':'portador de la Plaga','scourge':'Plaga','gargoyle':'gárgola',
    'majesty':'majestad','moonfire':'fuego lunar','brambles':'zarzas','splendor':'esplendor',
    'celestial':'celestial','lunar':'lunar','dreamstate':'estado onírico','faerie':'hada',
    'owlkin':'lechúcico','cenarius':'Cenarius','eclipse':'eclipse','typhoon':'tifón',
    'gale':'vendaval','moon':'luna','starfall':'lluvia de estrellas','sharpened':'afilado',
    'claws':'garras','shredding':'destripador','brutal':'brutal','nurturing':'nutriente',
    'reaction':'reacción','fittest':'aptitud','tenacity':'tenacidad','protector':'protector',
    'infected':'infectado','king':'rey','jungle':'jungla','tear':'lágrima','gore':'sangre',
    'berserk':'rabia','furor':'furor','naturalist':'naturalista','omen':'augurio',
    'clarity':'claridad','tranquil':'tranquilo','tranquility':'tranquilidad',
    'swiftmend':'Recrecimiento presto','perfection':'perfección','seed':'semilla',
    'replenish':'reabastecer','barkskin':'Piel de corteza','earthmother':'Madre Tierra',
    'growth':'crecimiento','monkey':'mono','revive':'reanimar','pathfinding':'rastrear',
    'mend':'sanación','bond':'vínculo','animal':'animal','handler':'cuidador',
    'ferocious':'feroz','catlike':'felino','invigoration':'revitalizar','serpent':'serpiente',
    'longevity':'longevidad','cobra':'cobra','kindred':'afín','spirits':'espíritus',
    'lethal':'letal','careful':'cuidadoso','throat':'garganta','efficiency':'eficiencia',
    'readiness':'preparación','experience':'experiencia','trueshot':'disparo certero',
    'marksman':'tirador','recuperation':'recuperación','quiver':'carcaj','silencing':'silenciador',
    'steady':'firme','marked':'marcado','chimera':'quimera','surefooted':'pisada firme',
    'entrapment':'atrapamiento','trap':'trampa','survivalist':'superviviente','scatter':'dispersión',
    'sniper':'francotirador','hunting':'caza','explosive':'explosivo','stability':'estabilidad',
    'student':'estudiante','shielding':'protección','counterspell':'contrahechizo',
    'torment':'tormento','blink':'Traslación','instability':'inestabilidad',
    'incanter':'conjurador','missile':'misil','netherwind':'Viento Abisal',
    'incineration':'incineración','fireball':'bola de fuego','ignite':'ignición',
    'flames':'llamas','mass':'masa','pyromaniac':'piromaníaco','fiery':'ígneo',
    'payback':'represalia','firestarter':'pirómano','dragon':'dragón','breath':'aliento',
    'streak':'racha','bomb':'bomba','floes':'témpanos','shards':'fragmentos',
    'veins':'venas','blizzard':'Ventisca','channeling':'canalización',
    'snap':'tromba','cone':'cono','shattered':'astillado','fingers':'dedos',
    'brain':'cerebro','enduring':'perdurable','chilled':'helado','unyielding':'inquebrantable',
    'lay':'imposición','wisdom':'sabiduría','purifying':'purificador','cleansing':'purificación',
    'enlightened':'iluminado','beacon':'señal','divinity':'divinidad','stoicism':'estoicismo',
    'sacrifice':'sacrificio','devotion':'devoción','sanctuary':'santuario','reckoning':'retribución',
    'duty':'deber','ardent':'ardiente','defender':'defensor','redoubt':'reducto',
    'avenger':'vengador','guarded':'protegido','templar':'templario','benediction':'bendición',
    'vindication':'vindicación','pursuit':'persecución','sanctity':'santidad','battle':'batalla',
    'crusade':'cruzada','purpose':'propósito','repentance':'arrepentimiento','wise':'sabio',
    'fanaticism':'fanatismo','swift':'presto','sheath':'vaina','twin':'gemelo',
    'silent':'silencioso','resolve':'resolución','martyrdom':'martirio','absolution':'absolución',
    'agility':'agilidad','burn':'quemadura','reflective':'reflexivo','enlightenment':'iluminación',
    'flash':'destello','renewed':'renovado','hope':'esperanza','rapture':'éxtasis',
    'aspiration':'aspiración','prayers':'oraciones','redemption':'redención','surge':'oleada',
    'lightwell':'pozo de Luz','body':'cuerpo','serendipity':'serendipia','circle':'círculo',
    'providence':'providencia','darkness':'oscuridad','affinity':'afinidad','scream':'grito',
    'flay':'tortura','veiled':'velado','weaving':'tejido','melt':'derretir','devouring':'devorador',
    'misery':'miseria','horror':'horror','suffering':'sufrimiento','twisted':'retorcido',
    'eviscerate':'eviscerar','remorseless':'despiadado','puncturing':'perforante','vile':'vil',
    'fleet':'ligero','footed':'pisada','kidney':'riñón','quick':'rápido','fate':'destino',
    'brew':'brebaje','deadened':'insensible','poisoner':'envenenador','tables':'tornas',
    'slice':'cortar','dice':'dados','riposte':'respuesta','close':'cercano','quarters':'combate',
    'kick':'patada','sprint':'esprintar','hack':'tajo','slash':'corte','twisting':'retorcido',
    'adrenaline':'adrenalina','rush':'subidón','unfair':'injusto','advantage':'ventaja',
    'surprise':'sorpresa','prey':'presa','spree':'aluvión','deception':'engaño',
    'opportunity':'oportunidad','sleight':'juego','hand':'mano','camouflage':'camuflaje',
    'elusiveness':'escurridizo','ghostly':'fantasmal','serrated':'dentado','blades':'hojas',
    'setup':'preparación','initiative':'iniciativa','ambush':'emboscada','heightened':'agudizado',
    'senses':'sentidos','preparation':'preparación','deeds':'hazañas','deadliness':'mortalidad',
    'enveloping':'envolvente','premeditation':'premeditación','cheat':'trampa','calling':'llamada',
    'waylay':'emboscada','honor':'honor','thieves':'ladrones','filthy':'sucio','slaughter':'matanza',
    'dance':'danza','reverberation':'reverberación','nova':'nova','echoes':'ecos','oath':'juramento',
    'overload':'sobrecarga','astral':'astral','shift':'cambio','thundering':'atronador',
    'ghost':'fantasma','wolf':'lobo','windfury':'Viento Furioso','dexterity':'destreza',
    'static':'estático','lash':'latigazo','quickness':'rapidez','earthen':'terrenal',
    'maelstrom':'vorágine','totemic':'totémico','reincarnation':'reencarnación',
    'restorative':'restaurador','purification':'purificación','tide':'marea','cleanse':'limpiar',
    'eternals':'eternos','awakening':'despertar','waves':'olas','riptide':'Mareas Vivas',
    'agony':'agonía','drain':'drenar','fear':'miedo','amplify':'amplificar','grim':'sombrío',
    'nightfall':'apocalipsis','exhaustion':'agotamiento','felhunter':'manáfago',
    'terror':'terror','malediction':'maledicción','unstable':'inestable','pandemic':'pandemia',
    'everlasting':'eterno','healthstone':'piedra de salud','synergy':'sinergia',
    'funnel':'canalizar','brutality':'brutalidad','succubus':'súcubo','link':'vínculo',
    'domination':'dominación','summoner':'invocador','feed':'alimentar','conjuror':'conjurador',
    'demonologist':'demonólogo','felguard':'guardia vil','nemesis':'némesis',
    'bane':'ruina','aftermath':'secuela','skin':'piel','cataclysm':'cataclismo',
    'destructive':'destructivo','nether':'abismo','emberstorm':'tormenta de brasas',
    'brimstone':'azufre','chaos':'caos','iron':'hierro','tactical':'táctico',
    'overpower':'Abrumar','impale':'Empalar','management':'gestión','taste':'gusto',
    'sweeping':'arrollador','second':'segundo','arms':'armas','juggernaut':'fuerza irresistible',
    'assault':'asalto','wrecking':'demolición','crew':'equipo','armored':'acorazado',
    'teeth':'dientes','voice':'voz','demoralizing':'desmoralizador','shout':'grito',
    'unbridled':'desbocada','cleave':'rajar','craze':'manía','commanding':'de mando',
    'enrage':'enfurecer','wish':'deseo','intercept':'interceptar','intensify':'intensificar',
    'bloodthirst':'sed de sangre','furious':'furioso','rampage':'desenfreno',
    'unending':'interminable','titan':'titán','grip':'empuñadura','bloodrage':'ira sangrienta',
    'clap':'atronar','last':'último','stand':'resistencia','reflection':'reflejo',
    'puncture':'punción','blow':'golpe','gag':'mordaza','order':'orden','defensive':'defensivo',
    'safeguard':'salvaguarda','warbringer':'belisario','devastate':'devastar',
    'board':'escudo','shockwave':'ola de choque'
  };

  const phrases = [
    ['critical strike chance','probabilidad de golpe crítico'],
    ['critical strike damage bonus','bonus de daño de golpe crítico'],
    ['critical effect chance','probabilidad de efecto crítico'],
    ['damage and healing done','daño y sanación infligidos'],
    ['damage done','daño infligido'],['damage taken','daño recibido'],
    ['damage over time','daño en el tiempo'],['bleed damage','daño de sangrado'],
    ['spell power','poder con hechizos'],['attack power','poder de ataque'],
    ['attack speed','velocidad de ataque'],['casting time','tiempo de lanzamiento'],
    ['cast time','tiempo de lanzamiento'],['mana cost','coste de maná'],
    ['cooldown','tiempo de reutilización'],['movement speed','velocidad de movimiento'],
    ['melee attacks','ataques cuerpo a cuerpo'],['melee weapons','armas cuerpo a cuerpo'],
    ['ranged attacks','ataques a distancia'],['ranged weapons','armas a distancia'],
    ['offhand weapon','arma de la mano izquierda'],['two-handed weapons','armas de dos manos'],
    ['one-handed weapon','arma de una mano'],['runic power','poder rúnico'],
    ['rage points','puntos de ira'],['rage point','punto de ira'],
    ['critical strikes','golpes críticos'],['critical strike','golpe crítico'],
    ['stun effects','efectos de aturdimiento'],['charm effects','efectos de embelesamiento'],
    ['disarm effects','efectos de desarme'],['healing spells','hechizos de sanación'],
    ['healing effects','efectos de sanación'],['helpful spells','hechizos beneficiosos'],
    ['maximum health','salud máxima'],['total health','salud total'],
    ['melee range','alcance cuerpo a cuerpo']
  ];

  const abilitiesFirst = Object.keys(abilities).sort((a,b)=>b.length-a.length);
  const phraseFirst = phrases.slice().sort((a,b)=>b[0].length-a[0].length);
  const wordFirst = Object.keys(terms).sort((a,b)=>b.length-a.length);

  function applyPairs(text, pairs) {
    let value = text;
    pairs.forEach(([from,to]) => {
      value = value.replace(new RegExp('\\b' + from.replace(/[.*+?^$|(){}[\]\\]/g,'\\$&') + '\\b','gi'),to);
    });
    return value;
  }
  function applyMap(text, map, keys) {
    let value = text;
    keys.forEach((from) => {
      value = value.replace(new RegExp('\\b' + from.replace(/[.*+?^$|(){}[\]\\]/g,'\\$&') + '\\b','gi'),map[from]);
    });
    return value;
  }
  function translateName(text) {
    const original = String(text || '').trim();
    if (!original) return '';
    const exact = names[original.toLowerCase()];
    if (exact) return exact;
    let value = applyMap(original,abilities,abilitiesFirst);
    value = applyMap(value,terms,wordFirst);
    value = value.replace(/\s+/g,' ').trim();
    return value.charAt(0).toUpperCase() + value.slice(1);
  }
  function translateDescription(text) {
    let value = String(text || '')
      .replace(/<br\s*\/?>/gi,' · ')
      .replace(/<[^>]*>/g,' ')
      .replace(/&nbsp;/gi,' ')
      .replace(/&amp;/gi,'&')
      .replace(/\s+/g,' ').trim();
    if (!value) return '';
    value = applyPairs(value,phraseFirst);
    value = applyMap(value,abilities,abilitiesFirst);
    value = value.replace(/\byour\b/gi,'tu').replace(/\byou\b/gi,'tú')
      .replace(/\bwhenever\b/gi,'cada vez que').replace(/\bwhile\b/gi,'mientras')
      .replace(/\bafter\b/gi,'después de').replace(/\bbefore\b/gi,'antes de')
      .replace(/\bwhen\b/gi,'cuando').replace(/\bwithin\b/gi,'en un radio de')
      .replace(/\bagainst\b/gi,'contra').replace(/\badditional\b/gi,'adicional')
      .replace(/\bincreases\b/gi,'aumenta').replace(/\bincrease\b/gi,'aumentar')
      .replace(/\breduces\b/gi,'reduce').replace(/\breduce\b/gi,'reducir')
      .replace(/\bgenerates\b/gi,'genera').replace(/\bgenerate\b/gi,'generar')
      .replace(/\bgrants\b/gi,'otorga').replace(/\bgives\b/gi,'otorga')
      .replace(/\bcauses\b/gi,'provoca').replace(/\bcause\b/gi,'provocar')
      .replace(/\bchance\b/gi,'probabilidad').replace(/\bchance to\b/gi,'probabilidad de')
      .replace(/\bby (\d+(?:\.\d+)?%)/gi,'un $1')
      .replace(/\bby (\d+(?:\.\d+)?) rage points?\b/gi,'en $1 puntos de ira')
      .replace(/\bby (\d+(?:\.\d+)?) sec(?:onds?)?\b/gi,'en $1 s')
      .replace(/\bfor (\d+(?:\.\d+)?) sec(?:onds?)?\b/gi,'durante $1 s')
      .replace(/\bfor (\d+(?:\.\d+)?) min(?:utes?)?\b/gi,'durante $1 min')
      .replace(/\b(\d+(?:\.\d+)?) sec(?:onds?)?\b/gi,'$1 s')
      .replace(/\b(\d+(?:\.\d+)?) min(?:utes?)?\b/gi,'$1 min')
      .replace(/\byards?\b/gi,'m').replace(/\byds\b/gi,'m')
      .replace(/\bpoints?\b/gi,'puntos').replace(/\bchance\b/gi,'probabilidad')
      .replace(/\b1 puntos\b/gi,'1 punto')
      .replace(/\b(tu) ([A-ZÁÉÍÓÚÑ][\wÁÉÍÓÚáéíóúñ ]*?) ability\b/gi,'$1 facultad $2')
      .replace(/\b([A-ZÁÉÍÓÚÑ][\wÁÉÍÓÚáéíóúñ ]*?) ability\b/gi,'facultad $1');
    value = applyMap(value,terms,wordFirst);
    value = value.replace(/\bthe\b/gi,'el').replace(/\band\b/gi,'y')
      .replace(/\bor\b/gi,'o').replace(/\bof\b/gi,'de')
      .replace(/\bwith\b/gi,'con').replace(/\bfrom\b/gi,'de')
      .replace(/\bin\b/gi,'en').replace(/\bto\b/gi,'a')
      .replace(/\ball\b/gi,'todos').replace(/\badditional\b/gi,'adicional')
      .replace(/\bactive\b/gi,'activo').replace(/\binstant\b/gi,'instantáneo')
      .replace(/\btarget\b/gi,'objetivo').replace(/\btargets\b/gi,'objetivos')
      .replace(/\bspell\b/gi,'hechizo').replace(/\bspells\b/gi,'hechizos')
      .replace(/\bability\b/gi,'facultad').replace(/\babilities\b/gi,'facultades')
      .replace(/\bdamage\b/gi,'daño').replace(/\bhealth\b/gi,'salud')
      .replace(/\bchance\b/gi,'probabilidad').replace(/\bcritical\b/gi,'crítico')
      .replace(/\bstrike\b/gi,'golpe').replace(/\bstrikes\b/gi,'golpes')
      .replace(/\battack\b/gi,'ataque').replace(/\battacks\b/gi,'ataques')
      .replace(/\bspeed\b/gi,'velocidad').replace(/\barmor\b/gi,'armadura')
      .replace(/\bpower\b/gi,'poder').replace(/\bmovement\b/gi,'movimiento')
      .replace(/\bthreat\b/gi,'amenaza').replace(/\bweapon\b/gi,'arma')
      .replace(/\bweapons\b/gi,'armas').replace(/\bmana\b/gi,'maná')
      .replace(/\brage\b/gi,'ira').replace(/\benergy\b/gi,'energía')
      .replace(/\bparry\b/gi,'parada').replace(/\bdodge\b/gi,'esquiva')
      .replace(/\bblock\b/gi,'bloqueo').replace(/\bstun\b/gi,'aturdimiento')
      .replace(/\bspirit\b/gi,'espíritu').replace(/\bstamina\b/gi,'aguante')
      .replace(/\bstrength\b/gi,'fuerza').replace(/\bagility\b/gi,'agilidad')
      .replace(/\bintellect\b/gi,'intelecto').replace(/\bduration\b/gi,'duración')
      .replace(/\bcost\b/gi,'coste').replace(/\bpoints\b/gi,'puntos')
      .replace(/\bpoint\b/gi,'punto').replace(/\bbase\b/gi,'base')
      .replace(/\bchance\b/gi,'probabilidad').replace(/\bphysical\b/gi,'físico')
      .replace(/\bmagical\b/gi,'mágico').replace(/\bholy\b/gi,'sagrado')
      .replace(/\bfrost\b/gi,'escarcha').replace(/\bfire\b/gi,'fuego')
      .replace(/\bshadow\b/gi,'sombras').replace(/\bnature\b/gi,'naturaleza')
      .replace(/\barcane\b/gi,'arcano').replace(/\bblood\b/gi,'sangre')
      .replace(/\bunholy\b/gi,'profano').replace(/\bpoison\b/gi,'veneno')
      .replace(/\bdisease\b/gi,'enfermedad').replace(/\bcurse\b/gi,'maldición')
      .replace(/\bparty\b/gi,'grupo').replace(/\braid\b/gi,'banda')
      .replace(/\bmembers\b/gi,'miembros').replace(/\bmember\b/gi,'miembro')
      .replace(/\bpet\b/gi,'mascota').replace(/\bpets\b/gi,'mascotas')
      .replace(/\bchance\b/gi,'probabilidad').replace(/\bmore\b/gi,'más')
      .replace(/\bless\b/gi,'menos').replace(/\bthan\b/gi,'que')
      .replace(/\balso\b/gi,'además').replace(/\bmaximum\b/gi,'máximo')
      .replace(/\btotal\b/gi,'total').replace(/\bvalue\b/gi,'valor')
      .replace(/\bused\b/gi,'utilizado').replace(/\buse\b/gi,'usar')
      .replace(/\busable\b/gi,'utilizable').replace(/\bnext\b/gi,'siguiente')
      .replace(/\bfirst\b/gi,'primero').replace(/\bnormal\b/gi,'normal')
      .replace(/\bhas\b/gi,'tiene').replace(/\bhave\b/gi,'tienes')
      .replace(/\bis\b/gi,'es').replace(/\bare\b/gi,'son')
      .replace(/\bwill\b/gi,'').replace(/\bcan\b/gi,'puede')
      .replace(/\bcannot\b/gi,'no puede').replace(/\bnot\b/gi,'no')
      .replace(/\bper\b/gi,'por').replace(/\bon\b/gi,'sobre')
      .replace(/\bat\b/gi,'a').replace(/\bup to\b/gi,'hasta')
      .replace(/\s+/g,' ').replace(/\s+([.,;:])/g,'$1').trim();
    value = value.charAt(0).toUpperCase() + value.slice(1);
    return value;
  }

  window.YanielTalentI18n = {
    name:translateName,
    tree:(value)=>trees[value] || value,
    description:translateDescription
  };
})();