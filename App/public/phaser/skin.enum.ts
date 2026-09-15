export enum SkinEnum {
  JANICE_SEXY = "janice_sexy",
  IAN_LABCOAT = "ian_labcoat",
  CHAO_LEATHER = "chao_leather",
  ROLAND_YULE = "roland_yule",
  ELEESHA_CLASSY = "eleesha_classy",
  RALUCA_ADDAMS = "raluca_addams",
  TERRENCE_BIKER = "terrence_biker",
  JIN_SU_GNANGNAN = "jin_su_gnangnan",
  HUA_PUPKIN = "hua_pupkin",
  JIN_SU_VAMPIRE = "jin_su_vampire",
  STEPHEN_SANTA = "stephen_santa",
  PAOLA_SANTA = "paola_santa",
  KUAN_ALBATOR = "kuan_albator",
  FINOLA_SKYWALKER = "finola_skywalker",
  GIOELE_BATHROBE = "gioele_bathrobe",
  CHUN_DALLAS = "chun_dallas",
  FRIEDA_GONADALF = "frieda_gonadalf",

  ICARUS_RED_BLACK = "icarus_red_black",
  PATROL_SHIP_BLASTER = "patrol_ship_blaster",
  PATROL_SHIP_GOLD = "patrol_ship_gold",
  PATROL_SHIP_TELSATRON = "patrol_ship_telsatron",
  PATROL_SHIP_RED_BLACK = "patrol_ship_red_black",
  SOFA_BROWN = "sofa_brown",
  SOFA_GREEN = "sofa_green",
  SOFA_PINK = "sofa_pink",
  SOFA_WHITE = "sofa_white",

  ALPHA_POSTER = "alpha_poster",

  //Projects
  MAGNETIC_NET = "magnetic_net",
  MAGNETIC_RETURN = "magnetic_return",
  QUANTUM_SENSORS = "quantum_sensors",
  AUTO_WATERING = "auto_watering",
  DISMANTLING = "dismantling",
  CHIPSET_ACCELERATION = "chipset_acceleration",
  PATROL_SHIP_LAUNCHER = "patrol_ship_launcher",
  BAY_DOOR_XXL = "bay_door_xxl",
  CALL_OF_DIRTY = "call_of_dirty",
  NOISE_REDUCER = "noise_reducer",
  ICARUS_LAVATORY = "icarus_lavatory",
  AUTO_RETURN_ICARUS = "auto_return_icarus",
  APERO_KITCHEN = "apero_kitchen",
  FOOD_RETAILER = "food_retailer",
  OXY_MORE = "oxy_more",
  BRIC_BROC = "bric_broc",
  ARMOUR_CORRIDOR = "armoured_corridors",
  GARDEN_INCUBATOR = "garden_incubator",
  GARDEN_LAMPS = "garden_lamps",
  LADYBUGS = "garden_ladybugs",
  NERON_PARTICIPATION = "neron_participation",
  ANTENNA_SPATIAL_WAVES = "antenna_spatial_waves",
  TURRET_TESLA = "turret_tesla",
  TURRET_CHARGE = "turret_charge",
  TARGETING_ASSIST = "targeting_assist",
  COFFEE_MACHINE_FISSION = "coffee_machine_fission",
  COFFEE_MACHINE_GUARANA = "coffee_machine_guarana",
  ICARUS_LARGE = "icarus_large",
  ICARUS_THRUSTER = "icarus_thruster",
  PLASMA_SHIELD_ACTIVE = "plasma_shield_active",
  TRASH_LOAD = "trash_load",
  FLOOR_HEATING = "floor_heating",
  DOOR_PISTON_DETECTOR = "door_piston_detector",
  PILGRED_ACTIVE = "pilgred_active",

  // researches
  ANTISPORE_GAS = "antispore_gas",
  ANABOLICS = "anabolics",
  CONSTIPASPORE_SERUM = "constipaspore_serum",
  MERIDON_SCRAMBLER = "meridon_scrambler",
  MUSH_HUNTER_ZC16H = "mush_hunter_zc16h",
  MUSHOVORE_BACTERIA = "mushovore_bacteria",
  MUSH_LANGUAGE = "mush_language",
  MUSH_RACES = "mush_races",
  MUSH_REPRODUCTIVE_SYSTEM = "mush_reproductive_system",
  NATAMY_RIFLE = "natamy_rifle",
  NCC_CONTACT_LENSES = "ncc_contact_lenses",
  PATULINE_SCRAMBLER = "patuline_scrambler",
  PERPETUAL_HYDRATION = "perpetual_hydration",
  SPORE_SUCKER = "spore_sucker",
  RETRO_FUNGAL_SERUM = "retro_fungal_serum",
  ULTRA_HEALING_POMADE = "ultra_healing_pomade",
  MUSHICIDE_SOAP = "mushicide_soap",
  MYCOALARM = "mycoalarm",

  // damage skins
  DAMAGE_TIER_1 = "damage_tier_1",
  DAMAGE_TIER_2 = "damage_tier_2",
  DAMAGE_TIER_3 = "damage_tier_3",

  // Miscellaneous
  REACTOR_BROKEN = "reactor_broken",
  REACTOR_IDLE = "reactor_idle",
  MUSH_DEAD = "mush_dead",

  TYPE_REPLACE = "type_replace",
  TYPE_HIDE = "type_hide",
  TYPE_SHOW = "type_show",
}


export interface FrameTransformation {
  initialFrame: string;
  newFrame: string;
  animationChange?: Array<{ duration: number; tileid: number }>;
}
export interface SkinInfo {
    key: string,
    type: string,
    frameChanges: { [index: string]: FrameTransformation },
}

// Skins are applied in alphabetical order of the skin slots
export const skinMap: { [index: string]: SkinInfo } = {
  [SkinEnum.JANICE_SEXY]: {
    key: "janiceSexy",
    type: SkinEnum.TYPE_REPLACE,
    frameChanges: {
      ["janice"]: {
        initialFrame: "janice",
        newFrame: "janice_sexy",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.NERON_PARTICIPATION]: {
    key: "neron_participation",
    type: SkinEnum.TYPE_REPLACE,
    frameChanges: {
      ["neron_core"]: {
        initialFrame: "neron_core",
        newFrame: "neron_core-participation",
        animationChange: undefined,
      },
      ["neron_terminal"]: {
        initialFrame: "neron_terminal",
        newFrame: "neron_terminal-participation",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.DOOR_PISTON_DETECTOR]: {
    key: "door_piston_detector",
    type: SkinEnum.TYPE_REPLACE,
    frameChanges: {
      ["door"]: {
        initialFrame: "door",
        newFrame: "door-red",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.MUSH_DEAD]: {
    key: "mush_dead",
    type: SkinEnum.TYPE_REPLACE,
    frameChanges: {
      ["tube"]: {
        initialFrame: "tube",
        newFrame: "tube-mush",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.REACTOR_BROKEN]: {
    key: "reactor_broken",
    type: SkinEnum.TYPE_REPLACE,
    frameChanges: {
      ["reactor"]: {
        initialFrame: "reactor",
        newFrame: "reactor-broken",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.REACTOR_IDLE]: {
    key: "reactor_idle",
    type: SkinEnum.TYPE_REPLACE,
    frameChanges: {
      ["reactor"]: {
        initialFrame: "reactor",
        newFrame: "reactor-idle",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.ICARUS_THRUSTER]: {
    key: "icarus_thruster",
    type: SkinEnum.TYPE_REPLACE,
    frameChanges: {
      ["icarus"]: {
        initialFrame: "icarus",
        newFrame: "icarus-thrusters",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.ICARUS_LARGE]: {
    key: "icarus_large",
    type: SkinEnum.TYPE_REPLACE,
    frameChanges: {
      ["icarus"]: { initialFrame: "icarus", newFrame: "icarus-large" },
      ["icarus-thrusters"]: {
        initialFrame: "icarus-thrusters",
        newFrame: "icarus-thrusters-large",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.ICARUS_RED_BLACK]: {
    key: "icarus_red_black",
    type: SkinEnum.TYPE_REPLACE,
    frameChanges: {
      ["icarus"]: { initialFrame: "icarus", newFrame: "icarus-red_black" },
      ["icarus-thrusters"]: {
        initialFrame: "icarus-thrusters",
        newFrame: "icarus-thrusters-red_black",
        animationChange: undefined,
      },
      ["icarus-large"]: {
        initialFrame: "icarus-large",
        newFrame: "icarus-large-red_black",
        animationChange: undefined,
      },
      ["icarus-thrusters-large"]: {
        initialFrame: "icarus-thrusters-large",
        newFrame: "icarus-thrusters-large-red_black",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.CALL_OF_DIRTY]: {
    key: "call_of_dirty",
    type: SkinEnum.TYPE_HIDE,
    frameChanges: {
      ["repair_patrol"]: {
        initialFrame: "repair_patrol",
        newFrame: "",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.APERO_KITCHEN]: {
    key: "kitchen_apero",
    type: SkinEnum.TYPE_REPLACE,
    frameChanges: {
      ["kitchen_part_1"]: {
        initialFrame: "kitchen_part_1",
        newFrame: "kitchen_part_1-apero",
        animationChange: undefined,
      },
      ["kitchen_part_2"]: {
        initialFrame: "kitchen_part_2",
        newFrame: "kitchen_part_2-apero",
        animationChange: undefined,
      },
      ["table"]: {
        initialFrame: "table",
        newFrame: "table-apero",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.ANTENNA_SPATIAL_WAVES]: {
    key: "antenna_spatial_waves",
    type: SkinEnum.TYPE_REPLACE,
    frameChanges: {
      ["antenna"]: {
        initialFrame: "antenna",
        newFrame: "antenna-spatial_waves",
        animationChange: [
          { duration: 100, tileid: 0 },
          { duration: 100, tileid: 1 },
          { duration: 100, tileid: 2 },
          { duration: 100, tileid: 3 },
          { duration: 100, tileid: 4 },
          { duration: 100, tileid: 5 },
          { duration: 100, tileid: 6 },
        ],
      },
    },
  },
  [SkinEnum.TURRET_TESLA]: {
    key: "turret_tesla",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["turret_tesla"]: {
        initialFrame: "turret_tesla",
        newFrame: "turret_tesla",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.TURRET_CHARGE]: {
    key: "turret_charge",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["turret_charge"]: {
        initialFrame: "turret_charge",
        newFrame: "turret_charge",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.TARGETING_ASSIST]: {
    key: "targeting_assist",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["targeting_assist"]: {
        initialFrame: "targeting_assist",
        newFrame: "targeting_assist",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.COFFEE_MACHINE_FISSION]: {
    key: "coffee_machine_fission",
    type: SkinEnum.TYPE_REPLACE,
    frameChanges: {
      ["coffee_machine"]: {
        initialFrame: "coffee_machine",
        newFrame: "coffee_machine-fission",
        animationChange: undefined,
      },
      ["coffee_machine-active"]: {
        initialFrame: "coffee_machine-active",
        newFrame: "coffee_machine-active-fission",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.COFFEE_MACHINE_GUARANA]: {
    key: "coffee_machine_guarana",
    type: SkinEnum.TYPE_REPLACE,
    frameChanges: {
      ["coffee_machine"]: {
        initialFrame: "coffee_machine",
        newFrame: "coffee_machine-guarana",
        animationChange: undefined,
      },
      ["coffee_machine-active"]: {
        initialFrame: "coffee_machine-active",
        newFrame: "coffee_machine-active-guarana",
        animationChange: undefined,
      },
      ["coffee_machine-fission"]: {
        initialFrame: "coffee_machine-fission",
        newFrame: "coffee_machine-fission-guarana",
        animationChange: undefined,
      },
      ["coffee_machine-active-fission"]: {
        initialFrame: "coffee_machine-active-fission",
        newFrame: "coffee_machine-active-fission-guarana",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.PATROL_SHIP_TELSATRON]: {
    key: "patrol_ship_telsatron",
    type: SkinEnum.TYPE_REPLACE,
    frameChanges: {
      ["patrol_ship"]: {
        initialFrame: "patrol_ship",
        newFrame: "patrol_ship-telsatron",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.PATROL_SHIP_BLASTER]: {
    key: "patrol_ship_blaster",
    type: SkinEnum.TYPE_REPLACE,
    frameChanges: {
      ["patrol_ship"]: {
        initialFrame: "patrol_ship",
        newFrame: "patrol_ship-blaster",
        animationChange: undefined,
      },
      ["patrol_ship-telsatron"]: {
        initialFrame: "patrol_ship-telsatron",
        newFrame: "patrol_ship-telsatron-blaster",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.PATROL_SHIP_GOLD]: {
    key: "patrol_ship_gold",
    type: SkinEnum.TYPE_REPLACE,
    frameChanges: {
      ["patrol_ship"]: {
        initialFrame: "patrol_ship",
        newFrame: "patrol_ship-gold",
        animationChange: undefined,
      },
      ["patrol_ship-blaster"]: {
        initialFrame: "patrol_ship-blaster",
        newFrame: "patrol_ship-gold-blaster",
        animationChange: undefined,
      },
      ["patrol_ship-telsatron"]: {
        initialFrame: "patrol_ship-telsatron",
        newFrame: "patrol_ship-gold-telsatron",
        animationChange: undefined,
      },
      ["patrol_ship-blaster-telsatron"]: {
        initialFrame: "patrol_ship-blaster-telsatron",
        newFrame: "patrol_ship-gold-blaster-telsatron",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.PATROL_SHIP_RED_BLACK]: {
    key: "patrol_ship_red_black",
    type: SkinEnum.TYPE_REPLACE,
    frameChanges: {
      ["patrol_ship"]: {
        initialFrame: "patrol_ship",
        newFrame: "patrol_ship-red_black",
        animationChange: undefined,
      },
      ["patrol_ship-blaster"]: {
        initialFrame: "patrol_ship-blaster",
        newFrame: "patrol_ship-red_black-blaster",
        animationChange: undefined,
      },
      ["patrol_ship-telsatron"]: {
        initialFrame: "patrol_ship-telsatron",
        newFrame: "patrol_ship-red_black-telsatron",
        animationChange: undefined,
      },
      ["patrol_ship-blaster-telsatron"]: {
        initialFrame: "patrol_ship-blaster-telsatron",
        newFrame: "patrol_ship-red_black-blaster-telsatron",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.AUTO_WATERING]: {
    key: "auto_watering",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["wall_box"]: {
        initialFrame: "wall_box",
        newFrame: "wall_box",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.QUANTUM_SENSORS]: {
    key: "quantum_sensors",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["quantum_sensors"]: {
        initialFrame: "quantum_sensors",
        newFrame: "quantum_sensors",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.ANABOLICS]: {
    key: "anabolics",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["anabolics"]: {
        initialFrame: "anabolics",
        newFrame: "anabolics",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.ANTISPORE_GAS]: {
    key: "antispore_gas",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["antispore_gas"]: {
        initialFrame: "antispore_gas",
        newFrame: "antispore_gas",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.DISMANTLING]: {
    key: "dismantling",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["dismantled_wall"]: {
        initialFrame: "dismantled_wall",
        newFrame: "dismantled_wall",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.CHIPSET_ACCELERATION]: {
    key: "chipset_acceleration",
    type: SkinEnum.TYPE_REPLACE,
    frameChanges: {
      ["scanner"]: {
        initialFrame: "scanner",
        newFrame: "scanner-overclocking",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.MAGNETIC_NET]: {
    key: "magnetic_net",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["magnetic_net"]: {
        initialFrame: "magnetic_net",
        newFrame: "magnetic_net",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.MAGNETIC_RETURN]: {
    key: "magnetic_return",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["magnetic_return"]: {
        initialFrame: "magnetic_return",
        newFrame: "magnetic_return",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.PATROL_SHIP_LAUNCHER]: {
    key: "patrol_ship_launcher",
    type: SkinEnum.TYPE_REPLACE,
    frameChanges: {
      ["small_takeoff_platform"]: {
        initialFrame: "small_takeoff_platform",
        newFrame: "small_takeoff_platform-launch_propulsion",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.BAY_DOOR_XXL]: {
    key: "bay_door_xxl",
    type: SkinEnum.TYPE_REPLACE,
    frameChanges: {
      ["bay_door"]: {
        initialFrame: "bay_door",
        newFrame: "bay_door-extralarge",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.NOISE_REDUCER]: {
    key: "noise_reducer",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["noise_reducer"]: {
        initialFrame: "noise_reducer",
        newFrame: "noise_reducer",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.ICARUS_LAVATORY]: {
    key: "icarus_lavatory",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["icarus_lavatory"]: {
        initialFrame: "icarus_lavatory",
        newFrame: "icarus_lavatory",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.AUTO_RETURN_ICARUS]: {
    key: "auto_return_icarus",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["auto_return_icarus"]: {
        initialFrame: "auto_return_icarus",
        newFrame: "auto_return_icarus",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.CONSTIPASPORE_SERUM]: {
    key: "constipaspore_serum",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["constipaspore_serum"]: {
        initialFrame: "constipaspore_serum",
        newFrame: "constipaspore_serum",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.MERIDON_SCRAMBLER]: {
    key: "meridon_scrambler",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["meridon_scrambler"]: {
        initialFrame: "meridon_scrambler",
        newFrame: "meridon_scrambler",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.MUSH_HUNTER_ZC16H]: {
    key: "mush_hunter_zc16h",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["mush_hunter_zc16h"]: {
        initialFrame: "mush_hunter_zc16h",
        newFrame: "mush_hunter_zc16h",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.MUSHOVORE_BACTERIA]: {
    key: "mushovore_bacteria",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["mushovore_bacteria"]: {
        initialFrame: "mushovore_bacteria",
        newFrame: "mushovore_bacteria",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.MUSH_LANGUAGE]: {
    key: "mush_language",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["mush_language"]: {
        initialFrame: "mush_language",
        newFrame: "mush_language",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.MYCOALARM]: {
    key: "mycoalarm",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["mycoalarm"]: {
        initialFrame: "mycoalarm",
        newFrame: "mycoalarm",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.MUSH_RACES]: {
    key: "mush_races",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["mush_races"]: {
        initialFrame: "mush_races",
        newFrame: "mush_races",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.MUSH_REPRODUCTIVE_SYSTEM]: {
    key: "mush_reproductive_system",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["mush_reproductive_system"]: {
        initialFrame: "mush_reproductive_system",
        newFrame: "mush_reproductive_system",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.NATAMY_RIFLE]: {
    key: "natamy_rifle",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["natamy_rifle"]: {
        initialFrame: "natamy_rifle",
        newFrame: "natamy_rifle",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.NCC_CONTACT_LENSES]: {
    key: "ncc_contact_lenses",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["ncc_contact_lenses"]: {
        initialFrame: "ncc_contact_lenses",
        newFrame: "ncc_contact_lenses",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.PATULINE_SCRAMBLER]: {
    key: "patuline_scrambler",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["patuline_scrambler"]: {
        initialFrame: "patuline_scrambler",
        newFrame: "patuline_scrambler",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.PERPETUAL_HYDRATION]: {
    key: "perpetual_hydration",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["perpetual_hydration"]: {
        initialFrame: "perpetual_hydration",
        newFrame: "perpetual_hydration",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.SPORE_SUCKER]: {
    key: "spore_sucker",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["spore_sucker"]: {
        initialFrame: "spore_sucker",
        newFrame: "spore_sucker",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.RETRO_FUNGAL_SERUM]: {
    key: "retro_fungal_serum",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["retro_fungal_serum"]: {
        initialFrame: "retro_fungal_serum",
        newFrame: "retro_fungal_serum",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.ULTRA_HEALING_POMADE]: {
    key: "ultra_healing_pomade",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["ultra_healing_pomade"]: {
        initialFrame: "ultra_healing_pomade",
        newFrame: "ultra_healing_pomade",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.GARDEN_LAMPS]: {
    key: "garden_lamp",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["garden_lamps"]: {
        initialFrame: "garden_lamps",
        newFrame: "garden_lamps",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.GARDEN_INCUBATOR]: {
    key: "garden_incubator",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["garden_incubator"]: {
        initialFrame: "garden_incubator",
        newFrame: "garden_incubator",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.LADYBUGS]: {
    key: "garden_ladybugs",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["garden_ladybugs"]: {
        initialFrame: "garden_ladybugs",
        newFrame: "garden_ladybugs",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.PILGRED_ACTIVE]: {
    key: "pilgred_active",
    type: SkinEnum.TYPE_REPLACE,
    frameChanges: {
      ["pilgred"]: {
        initialFrame: "pilgred",
        newFrame: "pilgred-active",
        animationChange: [
          { duration: 150, tileid: 0 },
          { duration: 150, tileid: 1 },
          { duration: 150, tileid: 2 },
          { duration: 150, tileid: 3 },
          { duration: 150, tileid: 4 },
          { duration: 150, tileid: 5 },
        ],
      },
      ["coffee_machine"]: {
        initialFrame: "coffee_machine",
        newFrame: "coffee_machine-active",
        animationChange: [
          { duration: 150, tileid: 0 },
          { duration: 150, tileid: 1 },
          { duration: 150, tileid: 2 },
          { duration: 150, tileid: 3 },
          { duration: 150, tileid: 4 },
          { duration: 150, tileid: 5 },
          { duration: 150, tileid: 6 },
          { duration: 150, tileid: 7 },
        ],
      },
    },
  },
  [SkinEnum.PLASMA_SHIELD_ACTIVE]: {
    key: "plasma_shield_active",
    type: SkinEnum.TYPE_REPLACE,
    frameChanges: {
      ["plasma_shield"]: {
        initialFrame: "plasma_shield",
        newFrame: "plasma_shield-active",
        animationChange: [
          { duration: 100, tileid: 0 },
          { duration: 100, tileid: 1 },
          { duration: 100, tileid: 2 },
          { duration: 100, tileid: 3 },
          { duration: 100, tileid: 4 },
          { duration: 100, tileid: 5 },
        ],
      },
    },
  },
  [SkinEnum.MUSHICIDE_SOAP]: {
    key: "mushicide_soap",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["mushicide_soap"]: {
        initialFrame: "mushicide_soap",
        newFrame: "mushicide_soap",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.OXY_MORE]: {
    key: "oxy_more",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["oxy_more"]: {
        initialFrame: "oxy_more",
        newFrame: "oxy_more",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.BRIC_BROC]: {
    key: "bric_broc",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["bric_broc"]: {
        initialFrame: "bric_broc",
        newFrame: "bric_broc",
        animationChange: undefined,
      },
      ["bric_broc_plates"]: {
        initialFrame: "bric_broc_plates",
        newFrame: "bric_broc_plates",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.FOOD_RETAILER]: {
    key: "pneumatic_distributor",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["pneumatic_distributor_reception"]: {
        initialFrame: "pneumatic_distributor_reception",
        newFrame: "pneumatic_distributor_reception",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.ARMOUR_CORRIDOR]: {
    key: "armoured_corridors",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["armoured_corridors"]: {
        initialFrame: "armoured_corridors",
        newFrame: "armoured_corridors",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.FLOOR_HEATING]: {
    key: "floor_heating",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["heating_floor"]: {
        initialFrame: "floor_heating",
        newFrame: "floor_heating",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.TRASH_LOAD]: {
    key: "trash_load",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["trash_load"]: {
        initialFrame: "trash_load",
        newFrame: "trash_load",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.DAMAGE_TIER_1]: {
    key: "damage_tier_1",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["ground_damage"]: {
        initialFrame: "ground_damage",
        newFrame: "ground_damage",
        animationChange: undefined,
      },
      ["hull_damage"]: {
        initialFrame: "hull_damage",
        newFrame: "hull_damage",
        animationChange: undefined,
      },
      ["leaks"]: {
        initialFrame: "leaks",
        newFrame: "leaks",
        animationChange: undefined,
      },
      ["electric_damage"]: {
        initialFrame: "electric_damage",
        newFrame: "electric_damage",
        animationChange: undefined,
      },
      ["fallen_plates"]: {
        initialFrame: "fallen_plates",
        newFrame: "fallen_plates",
        animationChange: undefined,
      },
      ["cables"]: {
        initialFrame: "cables",
        newFrame: "cables",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.DAMAGE_TIER_2]: {
    key: "damage_tier_1",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["ground_damage"]: {
        initialFrame: "ground_damage",
        newFrame: "ground_damage",
        animationChange: undefined,
      },
      ["hull_damage"]: {
        initialFrame: "hull_damage",
        newFrame: "hull_damage",
        animationChange: undefined,
      },
      ["leaks"]: {
        initialFrame: "leaks",
        newFrame: "leaks",
        animationChange: undefined,
      },
      ["electric_damage"]: {
        initialFrame: "electric_damage",
        newFrame: "electric_damage",
        animationChange: undefined,
      },
      ["fallen_plates"]: {
        initialFrame: "fallen_plates",
        newFrame: "fallen_plates",
        animationChange: undefined,
      },
      ["cables"]: {
        initialFrame: "cables",
        newFrame: "cables",
        animationChange: undefined,
      },
    },
  },
  [SkinEnum.DAMAGE_TIER_3]: {
    key: "damage_tier_1",
    type: SkinEnum.TYPE_SHOW,
    frameChanges: {
      ["ground_damage"]: {
        initialFrame: "ground_damage",
        newFrame: "ground_damage",
        animationChange: undefined,
      },
      ["hull_damage"]: {
        initialFrame: "hull_damage",
        newFrame: "hull_damage",
        animationChange: undefined,
      },
      ["leaks"]: {
        initialFrame: "leaks",
        newFrame: "leaks",
        animationChange: undefined,
      },
      ["electric_damage"]: {
        initialFrame: "electric_damage",
        newFrame: "electric_damage",
        animationChange: undefined,
      },
      ["fallen_plates"]: {
        initialFrame: "fallen_plates",
        newFrame: "fallen_plates",
        animationChange: undefined,
      },
      ["cables"]: {
        initialFrame: "cables",
        newFrame: "cables",
        animationChange: undefined,
      },
    },
  },
};
