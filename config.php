<?php
return [
  'ami' => [
    'host'   => 'localhost',
    'port'   => 5038,
    'user'   => 'usuario',
    'secret' => 'contraseña',
  ],

  // Tecnologías a considerar (puedes dejar solo una, o varias)
  'techs' => ['SIP', 'PJSIP', 'IAX2'],

  // Filtros de canal: si 'includes' está vacío, muestra TODO lo de techs.
  // Si agregas cadenas, se considerará match si CUALQUIERA aparece en el "Channel".
  // Ejemplos: 'AgentesVirtuales', 'atek', '190.131.231.158'
  // Ejemplo de varias troncales a la vez['AgentesVirtuales','atek','192.168.1.1']
  'channel_filter' => [
    'includes' => ['AgentesVirtuales'],   // <-- pon aquí nombre troncal o IP/parte de canal
  ],

  // UI / polling sin recarga (segundos)
  'ui' => [
    'autorefresh' => 7,        // 0 = desactivar auto-poll por defecto
  ],

  // Opciones para "Escuchar" (ChanSpy)
  'spy' => [
    'context'   => 'app-chanspy-custom',
    'exten'     => '1908',
    'priority'  => 1,
    'callerid'  => 'Monitor AI <070725>',
    'var_name'  => 'SPYCHAN',
    // Permitir que el usuario ingrese SOLO la extensión (se arma como TECH/EXT)
    'dial_tech' => 'SIP',      // SIP o PJSIP (se usa si el usuario escribe "1000" y no "SIP/1000")
  ],

  // Opciones para Transferir (blind)
  'transfer' => [
    'context'  => 'from-internal',
    'priority' => 1,
  ],
];

