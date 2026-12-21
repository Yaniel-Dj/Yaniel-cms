<?php
declare(strict_types=1);

namespace Yaniel\Models;

final class BattlegroundRepository
{
    public function all(): array
    {
        return [
            [
                'slug'=>'garganta-grito-de-guerra','name'=>'Garganta Grito de Guerra','english'=>'Warsong Gulch',
                'level'=>'10–80','teams'=>'10 contra 10','location'=>'Bosque de Ashenvale y Los Baldíos, Kalimdor',
                'factions'=>'Centinelas Ala de Plata (Alianza) contra Escoltas Grito de Guerra (Horda)',
                'win'=>'Gana el primer equipo que capture la bandera rival tres veces. Si se agota el tiempo, se aplican las condiciones de puntuación y desempate del campo.',
                'overview'=>'En este valle boscoso, dos equipos compiten por robar la bandera enemiga y devolverla a su propia base. La coordinación entre ataque, escolta y defensa es esencial.',
                'how_to_get'=>'Las entradas se encuentran en la frontera entre Ashenvale y Los Baldíos. También puedes apuntarte hablando con un maestro de batalla en una capital.',
                'objective'=>'Toma la bandera de la base contraria y llévala hasta tu base mientras tu propia bandera permanece en su pedestal.',
                'rules'=>['Para completar una captura, tu bandera debe estar en su pedestal.','Si el portador muere, la bandera cae y puede ser recogida por otro jugador o devuelta por el equipo defensor.','Montar, entrar en sigilo o activar una inmunidad mientras llevas la bandera hace que la sueltes.','Un jugador puede devolver la bandera propia caída haciendo clic sobre ella.','Las capturas devuelven ambas banderas a sus bases.'],
                'points'=>['Fortaleza Ala de Plata: base de la Alianza y punto de aparición de su bandera.','Aserradero Grito de Guerra: base de la Horda y punto de aparición de su bandera.','Túneles y caminos laterales: rutas para infiltrarse o interceptar al portador.','Potenciadores: ventajas temporales repartidas por el campo.'],
                'strategy'=>['Divide el grupo entre portador, escolta, ataque de apoyo y defensa de tu bandera.','No intentes capturar si tu bandera sigue en manos enemigas: organiza primero su recuperación.','Acompaña al portador con sanadores y jugadores capaces de controlar o frenar perseguidores.','Interrumpe al portador rival y comunica su posición al equipo.','Aprovecha los pasillos laterales para evitar enfrentamientos frontales cuando sea posible.'],
                'rewards'=>'Honor y Marca de honor de Garganta Grito de Guerra. La reputación corresponde a Centinelas Ala de Plata o Escoltas Grito de Guerra, según la facción.',
                'faq'=>[['q'=>'¿Cuántas capturas hacen falta para ganar?','a'=>'Tres capturas de la bandera enemiga.'],['q'=>'¿Se puede llevar la bandera montado o en sigilo?','a'=>'No. Esas acciones provocan que el portador suelte la bandera.']],
                'map_points'=>['Base de la Alianza','Base de la Horda','Bandera de cada equipo','Rutas y potenciadores'],
                'existing_map'=>'IMG_3915.webp','existing_detail'=>'IMG_3914.jpeg'
            ],
            [
                'slug'=>'cuenca-de-arathi','name'=>'Cuenca de Arathi','english'=>'Arathi Basin',
                'level'=>'20–80','teams'=>'15 contra 15','location'=>'Tierras Altas de Arathi, Reinos del Este',
                'factions'=>'Liga de Arathor (Alianza) contra Los Rapiñadores (Horda)',
                'win'=>'Gana el primer equipo que alcance 1.600 recursos en la versión 3.3.5a.',
                'overview'=>'La Liga de Arathor y Los Rapiñadores luchan por controlar cinco puntos de extracción. Mantener varias bases aumenta la velocidad con la que tu equipo acumula recursos.',
                'how_to_get'=>'La entrada de la Alianza está cerca de Refugio de la Zaga y la de la Horda al norte de Hammerfall, en las Tierras Altas de Arathi. También puedes entrar mediante un maestro de batalla.',
                'objective'=>'Captura y conserva los cinco puntos: Establos, Mina de oro, Herrería, Granja y Aserradero.',
                'rules'=>['Acércate a la bandera de un punto neutral para iniciar su captura.','Una base capturada empieza a generar recursos para tu equipo.','Cuantas más bases controles, más rápido aumentará tu marcador.','El equipo contrario puede disputar y capturar de nuevo cualquier punto.','Mantén defensores en las bases: un punto vacío puede cambiar de dueño rápidamente.'],
                'points'=>['Establos: cerca de la base de la Alianza.','Granja: cerca de la base de la Horda.','Herrería: punto central con gran valor estratégico.','Mina de oro: sector noreste del mapa.','Aserradero: sector suroeste y zona elevada.'],
                'strategy'=>['Asegura tres bases y mantenlas; dispersarse por las cinco suele debilitar la defensa.','La Herrería permite rotar con rapidez entre varios puntos, pero necesita refuerzos.','Deja uno o más defensores según la presión enemiga y avisa en cuanto aparezca un atacante.','Ataca en grupo una base concreta en vez de enviar jugadores aislados.','Si vas por detrás, cambia el ritmo con una captura coordinada y protege los puntos recién tomados.'],
                'rewards'=>'Honor, Marca de honor de la Cuenca de Arathi y reputación con la Liga de Arathor o Los Rapiñadores.',
                'faq'=>[['q'=>'¿Cuántos recursos se necesitan para ganar en 3.3.5a?','a'=>'1.600 recursos.'],['q'=>'¿Hay que controlar las cinco bases?','a'=>'No. Lo importante es mantener más puntos que el rival para generar recursos a mayor velocidad.']],
                'map_points'=>['Establos','Granja','Herrería','Mina de oro','Aserradero'],
                'existing_map'=>'IMG_3922.jpeg','existing_detail'=>'IMG_3923.webp'
            ],
            [
                'slug'=>'valle-de-alterac','name'=>'Valle de Alterac','english'=>'Alterac Valley',
                'level'=>'51–80','teams'=>'Hasta 40 contra 40','location'=>'Montañas de Alterac y Laderas de Trabalomas, Reinos del Este',
                'factions'=>'Guardia Pico Tormenta (Alianza) contra Clan Lobo Gélido (Horda)',
                'win'=>'La victoria principal se consigue derrotando al general enemigo: Vanndar Pico Tormenta o Drek’Thar. La partida también puede terminar cuando un equipo agota los refuerzos del contrario.',
                'overview'=>'En el valle nevado se enfrentan dos ejércitos numerosos. El avance depende de tomar cementerios, neutralizar torres y bunkers, controlar minas y abrir camino hasta el comandante rival.',
                'how_to_get'=>'Puedes apuntarte con un maestro de batalla en las capitales. El campo se encuentra en la región de las Montañas de Alterac y las Laderas de Trabalomas.',
                'objective'=>'Avanza por el valle, captura cementerios para acercar las resurrecciones, toma las torres enemigas y protege tus posiciones hasta llegar al general rival.',
                'rules'=>['Los cementerios capturados cambian el lugar donde resucitan los miembros de tu equipo.','Las torres y bunkers capturados pueden ser destruidos si permanecen bajo control hasta completar el proceso.','Las minas aportan recursos y honor mientras están controladas.','Los capitanes, tenientes y comandantes son objetivos secundarios que pueden aportar honor adicional.','Las bajas y ciertos eventos reducen los refuerzos; si llegan a cero, la partida termina.'],
                'points'=>['Dun Baldar: fortaleza y zona del general de la Alianza, Vanndar Pico Tormenta.','Fortaleza Lobo Gélido: base de la Horda y zona de Drek’Thar.','Cementerios Pico Tormenta, Puesto de Auxilio, Piedra de Hogar, Nieve Caída, Hielo Sangriento y Lobo Gélido.','Búnkeres Norte y Sur de Dun Baldar, Búnker Ala de Hielo y Búnker Piedra de Hogar.','Torre Hielo Sangriento, Torre Punto de Torre y torres Oeste y Este de Lobo Gélido.','Mina Hierro Profundo y Mina Diente Frío.'],
                'strategy'=>['Avanza en bloque y asegura los cementerios que sostienen la línea de ataque.','Asigna jugadores para defender tus torres y búnkeres mientras el resto presiona.','Evita perseguir enemigos lejos de los objetivos: el control del terreno es más importante.','Coordina el ataque al general y elimina primero las amenazas que puedan detener al grupo.','Protege a tu capitán y controla las minas cuando la situación del frente lo permita.'],
                'rewards'=>'Honor, Marca de honor del Valle de Alterac y reputación con Guardia Pico Tormenta o Clan Lobo Gélido.',
                'faq'=>[['q'=>'¿Cómo se gana el Valle de Alterac?','a'=>'Derrotando al general enemigo o haciendo que el rival agote sus refuerzos.'],['q'=>'¿Qué nivel mínimo se necesita?','a'=>'El campo de batalla está disponible desde el nivel 51.']],
                'map_points'=>['Dun Baldar y Vanndar Pico Tormenta','Fortaleza Lobo Gélido y Drek’Thar','Cementerios y puntos de resurrección','Torres y bunkers','Minas Hierro Profundo y Diente Frío'],
                'existing_map'=>'IMG_3925.webp','existing_detail'=>'IMG_3924.jpeg'
            ],
            [
                'slug'=>'ojo-de-la-tormenta','name'=>'Ojo de la Tormenta','english'=>'Eye of the Storm',
                'level'=>'61–80','teams'=>'15 contra 15','location'=>'Tormenta Abisal, Terrallende',
                'factions'=>'Alianza contra Horda',
                'win'=>'Gana el primer equipo que alcance 1.600 puntos en la versión 3.3.5a.',
                'overview'=>'En las islas flotantes de Tormenta Abisal, dos equipos compiten por cuatro torres y una bandera central. El control de las torres genera puntos de forma continua.',
                'how_to_get'=>'Se encuentra en Tormenta Abisal, Terrallende. Puedes apuntarte hablando con un maestro de batalla en una capital.',
                'objective'=>'Controla las cuatro torres y recoge la bandera del centro para entregarla en una torre que pertenezca a tu equipo.',
                'rules'=>['La presencia de jugadores cerca de una torre permite disputarla y capturarla.','Las torres controladas generan puntos de victoria de manera continua.','Cuantas más torres mantenga tu equipo, más rápido avanzará el marcador.','La bandera central debe llevarse hasta una torre propia para puntuar.','La entrega de la bandera aporta más puntos cuando tu equipo controla más torres.'],
                'points'=>['Ruinas Draenei: torre de uno de los extremos.','Torre de los Magos: posición elevada y punto de control.','Torre de los Elfos de Sangre: torre del extremo opuesto.','Ruinas del Atracador Vil: punto de control lateral.','Bandera de Tormenta Abisal: aparece en el centro del campo.'],
                'strategy'=>['Prioriza capturar y conservar torres: son la fuente constante de puntos.','Mantén al menos dos torres antes de arriesgar al equipo por la bandera central.','Escolta al portador hasta una torre propia y despeja el área de enemigos.','Divide el equipo en grupos para defender y responder rápidamente a las incursiones.','No abandones una torre para perseguir enemigos sin valorar el efecto en el marcador.'],
                'rewards'=>'Honor y Marca de honor del Ojo de la Tormenta.',
                'faq'=>[['q'=>'¿Cuántos puntos hacen falta para ganar en 3.3.5a?','a'=>'1.600 puntos de victoria.'],['q'=>'¿Qué objetivo da puntos de forma continua?','a'=>'Las torres que permanecen bajo control de tu equipo.']],
                'map_points'=>['Ruinas Draenei','Torre de los Magos','Torre de los Elfos de Sangre','Ruinas del Atracador Vil','Bandera central'],
                'existing_map'=>'IMG_3926.webp','existing_detail'=>'3C8F4970-6A12-4557-957D-058E03770812.jpeg'
            ],
            [
                'slug'=>'playa-de-los-ancestros','name'=>'Playa de los Ancestros','english'=>'Strand of the Ancients',
                'level'=>'71–80','teams'=>'15 contra 15','location'=>'Costa de Rasganorte',
                'factions'=>'Alianza y Horda alternan los papeles de atacantes y defensores',
                'win'=>'Cada equipo dispone de una ronda de ataque. Gana quien capture la reliquia en menos tiempo; si solo un equipo llega a ella, ese equipo vence.',
                'overview'=>'Este campo de batalla de asedio se juega en dos rondas. Un equipo ataca desde la costa mientras el otro defiende las puertas que protegen la reliquia de los titanes; después intercambian los papeles.',
                'how_to_get'=>'Puedes entrar mediante un maestro de batalla en una capital o en Dalaran. Está disponible para personajes de nivel 71 a 80.',
                'objective'=>'Como atacante, desembarca, captura cementerios, escolta los demoledores y destruye las puertas hasta alcanzar la reliquia. Como defensor, retrasa el avance y destruye los vehículos.',
                'rules'=>['Cada facción juega una ronda como atacante y otra como defensora.','Los atacantes utilizan demoledores y cargas de seforio para abrir las puertas.','Capturar cementerios adelantados permite resucitar más cerca del frente.','Los defensores pueden manejar cañones para dañar los vehículos de asedio.','El tiempo empleado en llegar a la reliquia determina el resultado al comparar las dos rondas.'],
                'points'=>['Embarcaderos y vehículos de asedio que permiten iniciar el ataque.','Cementerios Este, Oeste y Sur, que adelantan los puntos de resurrección.','Puertas exteriores e interiores que protegen el camino a la reliquia.','Cámara de las Reliquias de los Titanes: objetivo final del ataque.'],
                'strategy'=>['Atacantes: captura el cementerio más cercano, escolta los demoledores y concentra el daño en una puerta.','Atacantes: coloca cargas de seforio cuando sea posible y evita dejar los vehículos sin protección.','Defensores: utiliza los cañones contra los demoledores antes de que alcancen las puertas.','Defensores: protege los cementerios y retrocede de forma organizada hacia la última zona.','Compara los tiempos de ambas rondas y aprovecha cada minuto disponible.'],
                'rewards'=>'Honor y Marca de honor de Playa de los Ancestros.',
                'faq'=>[['q'=>'¿Cuántas rondas se juegan?','a'=>'Dos rondas: cada equipo ataca una vez y defiende una vez.'],['q'=>'¿Qué determina al ganador?','a'=>'El equipo que capture la reliquia en menos tiempo; si solo uno la captura, ese equipo gana.']],
                'map_points'=>['Embarcaderos y puntos de desembarco','Cementerios de avance','Puertas de defensa','Cañones y demoledores','Cámara de las Reliquias de los Titanes'],
                'existing_map'=>'IMG_3928.webp','existing_detail'=>'IMG_3927.jpeg'
            ],
            [
                'slug'=>'isla-de-la-conquista','name'=>'Isla de la Conquista','english'=>'Isle of Conquest',
                'level'=>'71–80','teams'=>'Hasta 40 contra 40','location'=>'Isla al norte de Rasganorte',
                'factions'=>'Alianza contra Horda',
                'win'=>'Cada equipo comienza con 300 refuerzos. Gana quien reduzca los refuerzos enemigos a cero o derrote al comandante de la fortaleza rival.',
                'overview'=>'Cuarenta jugadores por bando luchan por talleres, muelles, hangares y recursos para abrir una brecha en la fortaleza enemiga. La coordinación entre vehículos y grupos de asalto decide el combate.',
                'how_to_get'=>'Puedes apuntarte con un maestro de batalla en una capital o en Dalaran. Está disponible para personajes de nivel 71 a 80.',
                'objective'=>'Captura las instalaciones de la isla para conseguir vehículos y ventajas, destruye las puertas de la fortaleza enemiga y derrota a su comandante o agota sus refuerzos.',
                'rules'=>['Cada equipo empieza con 300 refuerzos y pierde unidades por las bajas.','El Taller permite construir máquinas de asedio y demoledores.','Los Muelles proporcionan vehículos como catapultas y lanzagujas.','El Hangar permite abordar una aeronave que ataca la fortaleza enemiga.','La Cantera y la Refinería aceleran la obtención de refuerzos para el equipo que las controla.','La muerte del comandante enemigo termina la batalla aunque queden refuerzos.'],
                'points'=>['Taller: construcción de vehículos pesados para derribar puertas.','Muelles: acceso a máquinas de asedio de largo alcance.','Hangar: aeronave para transportar jugadores y atacar la fortaleza.','Cantera y Refinería: instalaciones que mejoran el ritmo de refuerzos.','Fortalezas y puertas de la Alianza y la Horda: último objetivo terrestre.'],
                'strategy'=>['Al inicio, reparte grupos para capturar instalaciones clave sin abandonar la defensa de la base.','Protege el Taller y escolta los vehículos hasta las puertas enemigas.','Coordina el uso del Hangar con el asalto terrestre para dividir la defensa rival.','Mantén defensores en Cantera y Refinería para sostener la ventaja de refuerzos.','Evita bajas innecesarias y reúne fuerza suficiente antes de entrar en la fortaleza enemiga.'],
                'rewards'=>'Honor y Marca de honor de Isla de la Conquista.',
                'faq'=>[['q'=>'¿Con cuántos refuerzos empieza cada equipo?','a'=>'Con 300 refuerzos.'],['q'=>'¿Cuáles son las dos formas principales de ganar?','a'=>'Agotar los refuerzos enemigos o derrotar al comandante de su fortaleza.']],
                'map_points'=>['Taller','Muelles','Hangar','Cantera','Refinería','Fortaleza y comandante de cada facción'],
                'existing_map'=>'IMG_3930.webp','existing_detail'=>'IMG_3929.jpeg'
            ],
        ];
    }
}
