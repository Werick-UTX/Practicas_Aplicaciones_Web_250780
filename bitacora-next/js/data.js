/* =====================================================================
   DATOS DE LA BITÁCORA 
   ---------------------------------------------------------------------
   - "reflexion": tu opinión / aprendizaje (déjalo "" para mostrar el aviso)
   - tipo: "conferencia" | "magistral" | "taller" | "demo" | "clausura" | "receso"
   - Para quitar un evento, borra su bloque { ... }. Para agregar, copia uno.
   ===================================================================== */

const CONGRESO = {
  titulo: "Bitácora · Congreso NEXT UTXJ 2026",
  subtitulo: "Tecnologías de la Información · 23 al 27 de noviembre",
  autor: { nombre: "Erick Cruz Gonzalez", grupo: "4 C - DSM" },

  dias: [
    {
      id: "lunes", etiqueta: "Lunes", fecha: "23 nov", modalidad: "Conferencias virtuales",
      eventos: [
        {
          hora: "9:00 – 10:00", tipo: "conferencia", titulo: "De las Palabras a la Inteligencia Artificial: PLN en Español",
          ponente: "Dr. Víctor Giovanni Morales Trujillo", lugar: "Virtual",
          resumen: "Introducción al Procesamiento del Lenguaje Natural y cómo las máquinas aprenden a interpretar el español.",
          puntos: ["Del texto plano a los modelos de lenguaje", "Retos propios del español: variantes y contexto", "Aplicaciones: traducción, asistentes y análisis de texto"],
          reflexion: "Estuvo interesante ver cómo una computadora le puede entender al español, con todo y nuestros modismos. Explicó el proyecto en el que trabaja y me quedó más claro que los chatbots no son magia, es mucho dato y mucho entrenamiento."
        },
        {
          hora: "10:00 – 11:00", tipo: "conferencia", titulo: "Innovación digital con IA responsable e inclusiva",
          ponente: "Dra. Yenny Villuendas-Rey", lugar: "Virtual",
          resumen: "Sesgos algorítmicos, transparencia y representación equitativa al diseñar sistemas de IA.",
          puntos: ["Cómo nacen los sesgos en los datos y modelos", "La transparencia como requisito de confianza", "Diseñar tecnología que represente a todas las personas"],
          reflexion: "Me gustó que no solo hablaran de lo padre de la IA, sino de que también se puede equivocar y tratar mal a ciertos grupos si los datos vienen mal. Hay que fijarse bien de dónde salen los datos que le damos."
        },
        {
          hora: "11:00 – 12:00", tipo: "conferencia", titulo: "No se acabó el futuro: cómo trabajar con IA, LLMs y agentes sin quedarte atrás",
          ponente: "Mtra. Erika Vilches González", lugar: "Virtual",
          resumen: "Estrategias para integrar IA generativa y agentes en el trabajo diario y mantenerse vigente profesionalmente.",
          puntos: ["Qué son los LLMs y los agentes", "Habilidades que siguen siendo humanas", "Cómo empezar a usar IA como herramienta de trabajo"],
          reflexion: "Me quedo con la idea de que la IA no nos va a quitar la chamba si aprendemos a usarla. Platicó lo que hace con IA y agentes, y me dieron ganas de probar más herramientas."
        },
        {
          hora: "1:00 – 2:00", tipo: "conferencia", titulo: "Hackeando Mentes: la ingeniería social y su impacto en México",
          ponente: "MGTI. Ricardo Luis Ignacio Sánchez", lugar: "Virtual",
          resumen: "El factor humano como el eslabón más atacado en ciberseguridad y cómo se manifiesta en el contexto mexicano.",
          puntos: ["Técnicas comunes: phishing, pretexting, vishing", "Por qué funciona: urgencia, autoridad y confianza", "Hábitos para reducir el riesgo"],
          reflexion: "Lo que más me sacó de onda es que muchas veces es más fácil engañar a la persona que al sistema. Ahora lo pienso dos veces antes de dar clic en un link raro."
        },
        {
          hora: "2:00 – 3:00", tipo: "conferencia", titulo: "Ask Me Anything: pregunta lo que quieras a un Ex-Googler y emprendedor en IA Responsable",
          ponente: "Dr. Héctor Pérez-Urbina · Tlanextli Group", lugar: "Virtual",
          resumen: "Sesión abierta de preguntas sobre carrera en grandes tecnológicas, emprendimiento e IA responsable.",
          puntos: ["Experiencia en la industria tecnológica", "Emprender en IA con enfoque responsable", "Consejos para estudiantes de TI"],
          reflexion: "Estuvo más relajada porque era de preguntas y respuestas. Salieron dudas de carrera y de emprender, y se sintió cercano el ponente."
        },
        {
          hora: "3:00 – 4:00", tipo: "conferencia", titulo: "IA en entornos de desarrollo reales",
          ponente: "Ing. Irving Jahir Ramirez Flores", lugar: "Virtual",
          resumen: "Cómo se usa la IA en el flujo diario de un equipo de desarrollo, más allá de la demo.",
          puntos: ["Asistentes de código en proyectos reales", "Límites, errores y revisión humana", "Buenas prácticas de adopción"],
          reflexion: "Se vio que en el trabajo real la IA ayuda un montón, pero uno siempre tiene que revisar lo que genera. Explicó cómo la usan en sus proyectos."
        },
        {
          hora: "4:00 – 5:00", tipo: "conferencia", titulo: "Multimodal Architecture for Mobile Robot Navigation",
          ponente: "Mtro. Alexander Agudelo Cardenas", lugar: "Virtual",
          resumen: "Arquitectura que combina comandos en lenguaje natural con aprendizaje por demostración para navegar robots móviles.",
          puntos: ["Comandos de voz/texto como entrada", "Aprendizaje por demostración (LfD)", "Integración de percepción y planeación"],
          reflexion: "Estuvo bastante técnico, pero me gustó la idea de un robot que entiende lo que le dices y aprende viendo cómo se hacen las cosas."
        },
        {
          hora: "5:00 – 6:00", tipo: "conferencia", titulo: "Análisis de datos para la toma de decisiones estratégicas",
          ponente: "Dra. Lesly Katherin Herrera Riveros", lugar: "Virtual",
          resumen: "Cómo convertir datos en decisiones: del análisis descriptivo a la estrategia organizacional.",
          puntos: ["Preguntas de negocio antes que herramientas", "Indicadores y visualización", "Decisiones basadas en evidencia"],
          reflexion: "Me quedó que los datos solos no sirven de nada si no sabes qué preguntar. Explicó proyectos donde se usan para decidir cosas, y analizar datos es una chamba bien importante."
        }
      ]
    },
    {
      id: "martes", etiqueta: "Martes", fecha: "24 nov", modalidad: "Taller presencial",
      eventos: [
        {
          hora: "9:00 – 12:00", tipo: "taller", titulo: "Máster class de robótica con IA",
          ponente: "Dr. Omar Arturo Dominguez Ramírez", lugar: "Presencial · Lab 3",
          resumen: "Taller práctico donde la inteligencia artificial se aplica al control y comportamiento de sistemas robóticos.",
          puntos: ["Fundamentos de robótica y sensores", "IA aplicada a decisión y control", "Práctica guiada en laboratorio"],
          reflexion: "Lo más padre del congreso porque fue práctico y no solo escuchar. Ver cómo se junta la robótica con la IA y probar cosas en el laboratorio hace que se entienda mucho mejor."
        }
      ]
    },
    {
      id: "miercoles", etiqueta: "Miércoles", fecha: "25 nov", modalidad: "Centro Cultural Xicotepec",
      eventos: [
        {
          hora: "9:00 – 9:50", tipo: "conferencia", titulo: "Análisis de la marcha humana basado en IA y ambientes virtuales",
          ponente: "Dr. Juan Carlos González Islas", lugar: "Centro Cultural Xicotepec",
          resumen: "Uso de IA y entornos virtuales para estudiar y evaluar la forma de caminar de las personas.",
          puntos: ["Captura y análisis de movimiento", "Aplicaciones clínicas y de rehabilitación", "Realidad virtual como apoyo"],
          reflexion: "Me sorprendió que con IA y ambientes virtuales se pueda analizar cómo camina una persona. Explicó el proyecto que traen y se nota que sirve para cosas de rehabilitación."
        },
        {
          hora: "9:50 – 10:40", tipo: "conferencia", titulo: "Estado actual de la Inteligencia Artificial",
          ponente: "Dr. Felix Agustín Castro Espinoza", lugar: "Centro Cultural Xicotepec",
          resumen: "Panorama de hasta dónde ha llegado la IA, sus áreas principales y hacia dónde se dirige.",
          puntos: ["Ramas de la IA y su madurez", "Logros y limitaciones actuales", "Tendencias a corto plazo"],
          reflexion: "Estuvo bien para ubicarse en qué ya funciona y qué todavía le falta a la IA. Avanza rapidísimo y hay que mantenerse al día."
        },
        {
          hora: "10:40 – 11:30", tipo: "conferencia", titulo: "Conectar, proteger y evolucionar: seguridad informática en la era de la IA",
          ponente: "Ing. Sergio Cruz Molina", lugar: "Centro Cultural Xicotepec",
          resumen: "Cómo cambia la ciberseguridad cuando la IA entra tanto a la defensa como al ataque.",
          puntos: ["Nuevas amenazas potenciadas por IA", "IA como herramienta de defensa", "Cultura de seguridad en las organizaciones"],
          reflexion: "Va de la mano con la de ingeniería social del lunes: la IA también la usan los malos. Seguridad no es solo cosa de los de redes, nos toca a todos."
        },
        {
          hora: "12:00 – 12:50", tipo: "conferencia", titulo: "Machine Learning: aplicaciones en la salud",
          ponente: "Dra. Abril Valeria Uriarte Arcia", lugar: "Centro Cultural Xicotepec",
          resumen: "Casos donde el aprendizaje automático apoya la prevención, detección y seguimiento en el ámbito médico.",
          puntos: ["Modelos para apoyo clínico", "Calidad y privacidad de los datos de salud", "De la investigación a la práctica"],
          reflexion: "Muy padre ver el machine learning en algo que sí ayuda a las personas y no solo en apps. Explicó proyectos que están haciendo en el área de la salud."
        },
        {
          hora: "12:50 – 1:40", tipo: "conferencia", titulo: "La transición hacia el diagnóstico médico aumentado por IA",
          ponente: "Dr. Antonio Alarcón Paredes", lugar: "Centro Cultural Xicotepec",
          resumen: "El paso de herramientas de apoyo a un diagnóstico donde el médico y la IA trabajan en conjunto.",
          puntos: ["Qué significa «aumentado» y no «automatizado»", "Beneficios y riesgos", "Rol del profesional de la salud"],
          reflexion: "La idea es que la IA apoye al doctor, no que lo reemplace. Explicó sus proyectos y me gustó ese enfoque, aunque hay que cuidar que no se confíen de más."
        }
      ]
    },
    {
      id: "jueves", etiqueta: "Jueves", fecha: "26 nov", modalidad: "Cancha techada",
      eventos: [
        {
          hora: "9:00", tipo: "magistral", titulo: "Construyendo tu ventaja desde cero",
          ponente: "Adolfo Lazzari", lugar: "Conferencia magistral · Cancha techada",
          resumen: "Charla sobre cómo construir una ventaja competitiva personal y profesional partiendo desde el inicio.",
          puntos: ["Mentalidad y constancia", "Aprovechar oportunidades en tecnología", "Primeros pasos para diferenciarte"],
          reflexion: "Medio motivacional y con frases que ya hemos escuchado, pero no deja de servir: nadie te regala la ventaja, hay que empezar con lo que uno tiene y echarle ganas."
        }
      ]
    },
    {
      id: "viernes", etiqueta: "Viernes", fecha: "27 nov", modalidad: "Cancha techada",
      eventos: [
        {
          hora: "9:00", tipo: "demo", titulo: "6ª Demostración de Proyectos Integradores 2026",
          ponente: "Área de Tecnologías de la Información", lugar: "Cancha techada",
          resumen: "Exhibición de los proyectos integradores desarrollados por estudiantes del área de TI.",
          puntos: ["Proyectos con aplicación real", "Trabajo en equipo e integración de materias", "Retroalimentación del público"],
          reflexion: "Ver un poco de los proyectos de mis compañeros invita a reflexionar la diversidad de problemas que se pueden dar a resolver."
        },
        {
          hora: "10:30 – 11:00", tipo: "magistral", titulo: "Conferencia magistral (título por confirmar)",
          ponente: "Atleta Duilio Jared Carrillo González", lugar: "Cancha techada",
          resumen: "Experiencia de un atleta sobre disciplina, metas y superación. Completa el título según el programa final.",
          puntos: ["Disciplina y constancia", "Metas y resiliencia", "Lecciones aplicables a la vida profesional"],
          reflexion: "Fue de las motivacionales: disciplina, no rendirse y todo eso. Algo cliché, pero viniendo de un atleta se siente más real."
        },
        {
          hora: "11:00 – 11:30", tipo: "magistral", titulo: "¿IA-tú sabes?",
          ponente: "L.S.C.A. Raúl Eduardo Gonzalez Argote", lugar: "Cancha techada",
          resumen: "Acercamiento a la inteligencia artificial: qué es, qué puede hacer y qué conviene saber antes de usarla.",
          puntos: ["Conceptos básicos de IA", "Usos cotidianos y profesionales", "Pensamiento crítico frente a la IA"],
          reflexion: "Aquí la idea fue que debemos unirnos con la IA y no verla como enemiga. Usarla a nuestro favor sin dejar de pensar por nosotros mismos."
        },
        {
          hora: "11:30 – 12:00", tipo: "magistral", titulo: "Copilotos en el aula: código, algoritmos y el futuro de la educación con IA",
          ponente: "Por confirmar (revisa el programa)", lugar: "Cancha techada",
          resumen: "Cómo los copilotos de IA cambian la forma de aprender y enseñar programación y algoritmos.",
          puntos: ["Asistentes de código para aprender", "Riesgos: dependencia y plagio", "Nuevo rol del docente y del estudiante"],
          reflexion: "Habló de cómo los copilotos ayudan a aprender a programar. Sirven mucho, pero si les dejas todo no aprendes: son para apoyarte, no para hacerte la tarea."
        },
        {
          hora: "12:45 – 1:30", tipo: "magistral", titulo: "¿De qué escuela vienes?",
          ponente: "I.T.I.C. Rodolfo J. Cuevas Cabrera", lugar: "Cancha techada",
          resumen: "Reflexión sobre la formación académica y cómo se refleja en el camino profesional.",
          puntos: ["Valor de la formación técnica", "De la escuela al entorno laboral", "Identidad profesional"],
          reflexion: "La más personal: nos habló de su vida y de dónde viene. Lo que me llevo es que hay que chingarle más que los demás, porque nadie te asegura nada por la escuela de la que vengas."
        },
        {
          hora: "1:30 – 2:15", tipo: "magistral", titulo: "Del código al dato: construyendo la tecnología del futuro",
          ponente: "Ing. Uriel Arturo Leal Romero", lugar: "Cancha techada",
          resumen: "El recorrido que va de programar sistemas a aprovechar los datos como base de nuevas tecnologías.",
          puntos: ["Software y datos como un mismo ciclo", "Habilidades de ingeniería de datos", "Tecnologías emergentes"],
          reflexion: "Explicó los proyectos en los que trabaja y cómo los datos son la base de todo. Me dejó con ganas de meterle más a bases de datos y análisis."
        },
        {
          hora: "2:15 – 3:00", tipo: "magistral", titulo: "Más allá del producto: personas, procesos e innovación",
          ponente: "I.T.I.C. Edith Calva Pacheco", lugar: "Cancha techada",
          resumen: "Construir tecnología exitosa implica equipos, procesos claros y una cultura de innovación.",
          puntos: ["Personas en el centro del producto", "Procesos ágiles y mejora continua", "Innovar de forma sostenida"],
          reflexion: "Otra parecida a las motivacionales: personas, procesos, innovar. Me recordó que no basta con saber programar, también cuenta trabajar bien en equipo."
        },
        {
          hora: "3:00 – 3:45", tipo: "magistral", titulo: "Ecosistemas digitales",
          ponente: "M.B.A. Perla Salcedo Sánchez", lugar: "Cancha techada",
          resumen: "Cómo se conectan plataformas, empresas y usuarios en un ecosistema digital.",
          puntos: ["Plataformas e integración", "Modelos de negocio digitales", "Oportunidades para nuevos perfiles de TI"],
          reflexion: "También con su toque motivacional, pero con la idea clara de que hoy todo está conectado y ayuda tener una visión amplia, no solo saber un lenguaje."
        },
        {
          hora: "3:45", tipo: "clausura", titulo: "Clausura",
          ponente: "Ceremonia de cierre", lugar: "Cancha techada",
          resumen: "Cierre oficial del Congreso NEXT UTXJ 2026.",
          puntos: ["Conclusiones generales de la semana", "Reconocimientos", "Lo que me llevo del congreso"],
          reflexion: "Anunciaron al ganador de la presentación de los proyectos, dejando la presentacion de Rafa Carbajal pendiente"
        }
      ]
    }
  ]
};
