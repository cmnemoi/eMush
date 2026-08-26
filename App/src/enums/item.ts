import { getImgUrl } from '../utils/getImgUrl';

const PLASTIC_SCRAP = "plastic_scraps";
const METAL_SCRAP = "metal_scraps";
const ANTIGRAV_SCOOTER = "antigrav_scooter";
const MEDIKIT = "medikit";
const OSCILLOSCOPE = 'oscilloscope';
const ECHOLOCATOR = 'echolocator';

const BACTA = 'bacta';
const BETAPROPYL = 'betapropyl';
const EUFURYLATE = 'eufurylate';
const NEWKE = 'newke';
const PHUXX = 'phuxx';
const PINQ = 'pinq';
const PYMP = 'pymp';
const ROSEBUD = 'rosebud';
const SOMA = 'soma';
const SPYCE = 'spyce';
const TWINOID = 'twinoid';
const XENOX = 'xenox';

const CREEPNUT = "creepnut";
const BANANA = "banana";
const MEZTINE = 'meztine';
const GUNTIFLOP = 'guntiflop';
const PLOSHMINA = 'ploshmina';
const PRECATI = 'precati';
const BOTTINE = 'bottine';
const FRAGILANE = 'fragilane';
const ANEMOLE = 'anemole';
const PENICRAFT = 'peniraft';
const KUBINUS = 'kubinus';
const CALEBOOT = 'caleboot';
const FILANDRA = 'filandra';
const JUMPKIN = 'jumpkin';

const CREEPNUT_TREE = "creepist";
const BANANA_TREE = "banana_tree";
const CACTAX = 'cactax';
const BIFFLON = 'bifflon';
const PULMMINAGRO = 'pulminagro';
const PRECATUS = 'precatus';
const BUTTALIEN = 'buttalien';
const PLATACIA = 'platacia';
const TUBILISCUS = 'tubiliscus';
const GRAAPSHOOT = 'graapshoot';
const FIBONICCUS = 'fiboniccus';
const MYCOPIA = 'mycopia';
const ASPERAGUNK = 'asperagunk';
const BUMPJUMPKIN = 'bumpjumpkin';

const BLUEPRINT = "blueprint";
const SNIPER_HELMET = "sniper_helmet";
const APPRENTRON = "apprentron";
const COMMANDERS_MANUAL = "commanders_manual";
const MUSH_RESEARCH_REVIEW = "mush_research_review";
const MAD_KUBE = "mad_kube";
const MICROWAVE = "microwave";
const SUPERFREEZER = "superfreezer";
const HYDROPOT = "hydropot";
const PLASTENITE_ARMOR = "plastenite_armor";
const CAMERA_ITEM = "camera_item";
const EXTINGUISHER = "extinguisher";
const DUCT_TAPE = "duct_tape";
const HACKER_KIT = "hacker_kit";
const QUADRIMETRIC_COMPASS = "quadrimetric_compass";
const ADJUSTABLE_WRENCH = "adjustable_wrench";
const APRON = "stainproof_apron";
const BLOCK_POST_IT = "block_of_post_it";
const POST_IT = "post_it";
const ROPE = "rope";
const DRILL = "drill";
const GLOVES = "protective_gloves";
const SOAP = "soap";
const TABULATRIX = "tabulatrix";
const THICK_TUBE = "thick_tube";
const OXYGEN_CAPSULE = "oxygen_capsule";
const FUEL_CAPSULE = "fuel_capsule";
const SPACE_CAPSULE = "space_capsule";
const BANDAGE = "bandage";
const SPORE_SUCKER = "spore_sucker";
const SPACESUIT = "spacesuit";
const THERMOSENSOR = "thermosensor";
const OLD_T_SHIRT = "old_t_shirt";
const BABEL_MODULE = "babel_module";
const WHITE_FLAG = "white_flag";
const LUMP_OF_COAL = "lump_of_coal";
const EVIL_COMPASS = "evil_compass";
const SWEDISH_SOFA_KIT = "swedish_sofa_kit";
const JUKEBOX_KIT = "jukebox_kit";
const STRAWMAN = "strawman";
const SPACESHIP_KEYS = "spaceship_keys";
const MULTIPASS = "multipass";
const ANTIQUE_PERFUME_ITEM = "antique_perfume_item";
const MEGAPHONE = "megaphone";
const SHIP_BLANKET = "ship_blanket";
const SCHOOLBOOKS = "schoolbooks";
const RESET_VACCINE = "reset_vaccine";

//containers
const ANNIVERSARY_GIFT = "anniversary_gift";
const COFFEE_THERMOS = "coffee_thermos";
const LUNCHBOX = "lunchbox";
const FRUIT_BASKET = "fruit_basket";
const DEBRIS_PRINTER = "debris_printer";

//means of communication
const ITRACKIE = "itrackie";
const TRACKER = "tracker";
const WALKIE_TALKIE = "walkie_talkie";
const ITRACKIE_2 = "itrackie_2";

// artefacts
const ALIEN_BOTTLE_OPENER = 'alien_bottle_opener';
const ALIEN_HOLOGRAPHIC_TV = "alien_holographic_tv";
const INVERTEBRATE_SHELL = "invertebrate_shell";
const JAR_OF_ALIEN_OIL = "jar_of_alien_oil";
const MAGELLAN_LIQUID_MAP = "magellan_liquid_map";
const PRINTED_CIRCUIT_JELLY = "printed_circuit_jelly";
const ROLLING_BOULDER = 'rolling_boulder';
const STARMAP_FRAGMENT = "starmap_fragment";
const WATER_STICK = "water_stick";

// weapons
const BLASTER = "blaster";
const GRENADE = "grenade";
const KNIFE = "knife";
const LIZARO_JUNGLE = "lizaro_jungle";
const NATAMY_RIFLE = "natamy_rifle";
const OLD_FAITHFUL = "old_faithful";
const ROCKET_LAUNCHER = "rocket_launcher";
const CHEFS_KNIFE = "chefs_knife";
const LUCKY_LIZARO = "lucky_lizaro";
const SECURITY_BLASTER = "security_blaster";
const ALIEN_BLASTER = "alien_blaster";

// food
const COFFEE = "coffee";
const STANDARD_RATION = "standard_ration";
const COOKED_RATION = "cooked_ration";
const ORGANIC_WASTE = "organic_waste";
const ALIEN_STEAK = "alien_steak";
const ALIEN_FISH = "alien_fish";
const ALIEN_INSECT = "alien_insect";
const SUPERVITAMIN_BAR = "supervitamin_bar";
const LOMBRICK_BAR = "lombrick_bar";
const SPACE_POTATO = "space_potato";
const PROACTIVE_PUFFED_RICE = "proactive_puffed_rice";

// NPCs
const SUPPORT_DRONE = "support_drone";
const EVIL_DRONE = "evil_drone";
const SCHRODINGER = "schrodinger";
const PAVLOV = "pavlov";

// Documents
const DOCUMENT = "document";
const MUSH_GENOME_DISK = "mush_genome_disk";

// Research
const ANABOLIC = "anabolic";
const MUSH_SAMPLE = "mush_sample";
const MYCO_ALARM = "myco_alarm";
const NCC_LENSES = "ncc_lenses";
const RETRO_FUNGAL_SERUM = "retro_fungal_serum";
const SUPER_SOAPER = "super_soaper";

const SWEDISH_SOFA = "swedish_sofa";

const TREASURE_HUNT_TABLET = "treasure_hunt_tablet";
const TREASURE_HUNT_DEVICE = "treasure_hunt_device";
const TREASURE_HUNT_PET = "treasure_hunt_pet";
const TREASURE_HUNT_SPACE_CHICKEN = "treasure_hunt_space_chicken";
const TREASURE_HUNT_CHEST_CLOSED = "treasure_hunt_chest_closed";
const TREASURE_HUNT_CHEST_OPENED = "treasure_hunt_chest_opened";

export const itemEnum: {[index: string]: {image: string}} = {
    [ALIEN_BOTTLE_OPENER]: {
        'image': getImgUrl('items/alien_can_opener.jpg')
    },
    [ECHOLOCATOR]: {
        'image': getImgUrl('items/echo_sounder.jpg')
    },
    [ROLLING_BOULDER]: {
        'image': getImgUrl('items/rolling_boulder.jpg')
    },
    [OSCILLOSCOPE]: {
        'image': getImgUrl('items/wavoscope.jpg')
    },
    [MEDIKIT]: {
        'image': getImgUrl('items/medikit.jpg')
    },
    [BANDAGE]: {
        'image': getImgUrl('items/bandage.jpg')
    },
    [ANTIGRAV_SCOOTER]: {
        'image': getImgUrl('items/antigrav_scooter.jpg')
    },
    [JAR_OF_ALIEN_OIL]: {
        'image': getImgUrl('items/alien_oil.jpg')
    },
    [COFFEE]: {
        'image': getImgUrl('items/coffee.jpg')
    },
    [METAL_SCRAP]: {
        'image': getImgUrl('items/metal_scraps.jpg')
    },
    [PLASTIC_SCRAP]: {
        'image': getImgUrl('items/plastic_scraps.jpg')
    },
    [APPRENTRON]: {
        'image': getImgUrl('items/book.jpg')
    },
    [COMMANDERS_MANUAL]: {
        'image': getImgUrl('items/manuel_violet.png')
    },
    [MUSH_RESEARCH_REVIEW]: {
        'image': getImgUrl('items/manuel_violet.png')
    },
    [BLUEPRINT]: {
        'image': getImgUrl('items/blueprint.jpg')
    },
    [SNIPER_HELMET]: {
        'image': getImgUrl('items/aiming_helmet.jpg')
    },
    [STANDARD_RATION]: {
        'image': getImgUrl('items/ration_0.jpg')
    },
    [COOKED_RATION]: {
        'image': getImgUrl('items/ration_1.jpg')
    },
    [MAD_KUBE]: {
        'image': getImgUrl('items/mad_kube.jpg')
    },
    [MICROWAVE]: {
        'image': getImgUrl('items/microwave.jpg')
    },
    [SUPERFREEZER]: {
        'image': getImgUrl('items/freezer.jpg')
    },
    [HYDROPOT]: {
        'image': getImgUrl('items/tree_pot.jpg')
    },

    [TWINOID]: {
        'image': getImgUrl('items/drug/drug_0.jpg')
    },
    [XENOX]: {
        'image': getImgUrl('items/drug/drug_1.jpg')
    },
    [PHUXX]: {
        'image': getImgUrl('items/drug/drug_2.jpg')
    },
    [EUFURYLATE]: {
        'image': getImgUrl('items/drug/drug_3.jpg')
    },
    [SOMA]: {
        'image': getImgUrl('items/drug/drug_4.jpg')
    },
    [SPYCE]: {
        'image': getImgUrl('items/drug/drug_5.jpg')
    },
    [NEWKE]: {
        'image': getImgUrl('items/drug/drug_6.jpg')
    },
    [PINQ]: {
        'image': getImgUrl('items/drug/drug_7.jpg')
    },
    [BACTA]: {
        'image': getImgUrl('items/drug/drug_8.jpg')
    },
    [BETAPROPYL]: {
        'image': getImgUrl('items/drug/drug_9.jpg')
    },
    [PYMP]: {
        'image': getImgUrl('items/drug/drug_10.jpg')
    },
    [ROSEBUD]: {
        'image': getImgUrl('items/drug/drug_11.jpg')
    },

    [BANANA_TREE]: {
        'image': getImgUrl('items/plant/fruit_tree00.jpg')
    },
    [BANANA]: {
        'image': getImgUrl('items/fruit/fruit00.jpg')
    },
    [CREEPNUT_TREE]: {
        'image': getImgUrl('items/plant/fruit_tree01.jpg')
    },
    [CREEPNUT]: {
        'image': getImgUrl('items/fruit/fruit01.jpg')
    },
    [CACTAX]: {
        'image': getImgUrl('items/plant/fruit_tree02.jpg')
    },
    [MEZTINE]: {
        'image': getImgUrl('items/fruit/fruit02.jpg')
    },
    [BIFFLON]: {
        'image': getImgUrl('items/plant/fruit_tree03.jpg')
    },
    [GUNTIFLOP]: {
        'image': getImgUrl('items/fruit/fruit03.jpg')
    },
    [PULMMINAGRO]: {
        'image': getImgUrl('items/plant/fruit_tree04.jpg')
    },
    [PLOSHMINA]: {
        'image': getImgUrl('items/fruit/fruit04.jpg')
    },
    [PRECATUS]: {
        'image': getImgUrl('items/plant/fruit_tree05.jpg')
    },
    [PRECATI]: {
        'image': getImgUrl('items/fruit/fruit05.jpg')
    },
    [BUTTALIEN]: {
        'image': getImgUrl('items/plant/fruit_tree06.jpg')
    },
    [BOTTINE]: {
        'image': getImgUrl('items/fruit/fruit06.jpg')
    },
    [PLATACIA]: {
        'image': getImgUrl('items/plant/fruit_tree07.jpg')
    },
    [FRAGILANE]: {
        'image': getImgUrl('items/fruit/fruit07.jpg')
    },
    [TUBILISCUS]: {
        'image': getImgUrl('items/plant/fruit_tree08.jpg')
    },
    [ANEMOLE]: {
        'image': getImgUrl('items/fruit/fruit08.jpg')
    },
    [GRAAPSHOOT]: {
        'image': getImgUrl('items/plant/fruit_tree09.jpg')
    },
    [PENICRAFT]: {
        'image': getImgUrl('items/fruit/fruit09.jpg')
    },
    [FIBONICCUS]: {
        'image': getImgUrl('items/plant/fruit_tree10.jpg')
    },
    [KUBINUS]: {
        'image': getImgUrl('items/fruit/fruit10.jpg')
    },
    [MYCOPIA]: {
        'image': getImgUrl('items/plant/fruit_tree11.jpg')
    },
    [CALEBOOT]: {
        'image': getImgUrl('items/fruit/fruit11.jpg')
    },
    [ASPERAGUNK]: {
        'image': getImgUrl('items/plant/fruit_tree12.jpg')
    },
    [FILANDRA]: {
        'image': getImgUrl('items/fruit/fruit12.jpg')
    },
    [BUMPJUMPKIN]: {
        'image': getImgUrl('items/plant/fruit_tree13.jpg')
    },
    [JUMPKIN]: {
        'image': getImgUrl('items/fruit/fruit13.jpg')
    },

    [PLASTENITE_ARMOR]: {
        'image': getImgUrl('items/plastenite_armor.jpg')
    },
    [CAMERA_ITEM]: {
        'image': getImgUrl('items/camera.jpg')
    },
    [EXTINGUISHER]: {
        'image': getImgUrl('items/extinguisher.jpg')
    },
    [DUCT_TAPE]: {
        'image': getImgUrl('items/duck_tape.jpg')
    },
    [BLASTER]: {
        'image': getImgUrl('items/blaster.jpg')
    },
    [SECURITY_BLASTER]: {
        'image': getImgUrl('items/security_blaster.png')
    },
    [ALIEN_BLASTER]: {
        'image': getImgUrl('items/alien_blaster.png')
    },
    [HACKER_KIT]: {
        'image': getImgUrl('items/hacker_kit.jpg')
    },
    [GRENADE]: {
        'image': getImgUrl('items/grenade.jpg')
    },
    [QUADRIMETRIC_COMPASS]: {
        'image': getImgUrl('items/quad_compass.jpg')
    },
    [ADJUSTABLE_WRENCH]: {
        'image': getImgUrl('items/wrench.jpg')
    },
    [APRON]: {
        'image': getImgUrl('items/apron.jpg')
    },
    [BLOCK_POST_IT]: {
        'image': getImgUrl('items/postit_bloc.jpg')
    },
    [POST_IT]: {
        'image': getImgUrl('items/postit.jpg')
    },
    [ROPE]: {
        'image': getImgUrl('items/rope.jpg')
    },
    [DRILL]: {
        'image': getImgUrl('items/driller.jpg')
    },
    [KNIFE]: {
        'image': getImgUrl('items/knife.jpg')
    },
    [GLOVES]: {
        'image': getImgUrl('items/protection_gloves.jpg')
    },
    [SOAP]: {
        'image': getImgUrl('items/soap.jpg')
    },
    [TABULATRIX]: {
        'image': getImgUrl('items/printer.jpg')
    },
    [OXYGEN_CAPSULE]: {
        'image': getImgUrl('items/oxy_capsule.jpg')
    },
    [FUEL_CAPSULE]: {
        'image': getImgUrl('items/fuel_capsule.jpg')
    },
    [THICK_TUBE]: {
        'image': getImgUrl('items/thick_tube.jpg')
    },
    [SPACE_CAPSULE]: {
        'image': getImgUrl('items/space_capsule.jpg')
    },
    [SPORE_SUCKER]: {
        'image': getImgUrl('items/spore_sucker.jpg')
    },
    [ALIEN_HOLOGRAPHIC_TV]: {
        'image': getImgUrl('items/alien_holographic_tv.jpg')
    },
    [WALKIE_TALKIE]: {
        'image': getImgUrl('items/walkie_talkie.jpg')
    },
    [TRACKER]: {
        'image': getImgUrl('items/tracker.jpg')
    },
    [ITRACKIE]: {
        'image': getImgUrl('items/super_talkie.jpg')
    },
    [ITRACKIE_2]: {
        'image': getImgUrl('items/hyper_talkie.png')
    },
    [ORGANIC_WASTE]: {
        'image': getImgUrl('items/organic_waste.jpg')
    },
    [SPACESUIT]: {
        'image': getImgUrl('items/space_suit.jpg')
    },
    [MAGELLAN_LIQUID_MAP]: {
        'image': getImgUrl('items/magellan_liquid_map.jpg')
    },
    [STARMAP_FRAGMENT]: {
        'image': getImgUrl('items/super_map.jpg')
    },
    [WATER_STICK]: {
        'image': getImgUrl('items/water_stick.jpg')
    },
    [INVERTEBRATE_SHELL]: {
        'image': getImgUrl('items/insectoid_shell.jpg')
    },
    [PRINTED_CIRCUIT_JELLY]: {
        'image': getImgUrl('items/computer_jelly.jpg')
    },
    [OLD_FAITHFUL]: {
        'image': getImgUrl('items/machine_gun.jpg')
    },
    [ROCKET_LAUNCHER]: {
        'image': getImgUrl('items/missile_launcher.jpg')
    },
    [LIZARO_JUNGLE]: {
        'image': getImgUrl('items/sniper_riffle.jpg')
    },
    [NATAMY_RIFLE]: {
        'image': getImgUrl('items/natamy_riffle.jpg')
    },
    [ALIEN_STEAK]: {
        'image': getImgUrl('items/alien_steak.jpg')
    },
    [ALIEN_FISH]: {
        'image': getImgUrl('items/alien_fish.png')
    },
    [ALIEN_INSECT]: {
        'image': getImgUrl('items/alien_insect.png')
    },
    [THERMOSENSOR]: {
        'image': getImgUrl('items/heat_seeker.jpg')
    },
    [OLD_T_SHIRT]: {
        'image': getImgUrl('items/old_shirt.jpg')
    },
    [BABEL_MODULE]: {
        'image': getImgUrl('items/trad_module.jpg')
    },
    [WHITE_FLAG]: {
        'image': getImgUrl('items/white_flag.jpg')
    },
    [STRAWMAN]: {
        'image': getImgUrl('items/strawDerek.png')
    },
    [SUPPORT_DRONE] : {
        'image': getImgUrl('items/help_drone.jpg')
    },
    [EVIL_DRONE] : {
        'image': getImgUrl('items/evil_drone.png')
    },
    [SCHRODINGER] : {
        'image': getImgUrl('items/body_cat.jpg')
    },
    [PAVLOV] : {
        'image': getImgUrl('items/body_dog.jpg')
    },
    [DOCUMENT]: {
        'image': getImgUrl('items/document.jpg')
    },
    [ANABOLIC]: {
        'image': getImgUrl('items/anabolic.jpg')
    },
    [MUSH_SAMPLE]: {
        'image': getImgUrl('items/mush_sample.jpg')
    },
    [RETRO_FUNGAL_SERUM]: {
        'image': getImgUrl('items/retro_fungal_serum.jpg')
    },
    [MUSH_GENOME_DISK]: {
        'image': getImgUrl('items/mush_floppy_disk.jpg')
    },
    [NCC_LENSES]: {
        'image': getImgUrl('items/ncc_lens.jpg')
    },
    [MYCO_ALARM]: {
        'image': getImgUrl('items/myco_alarm.jpg')
    },
    [SUPER_SOAPER]: {
        'image': getImgUrl('items/super_soap.jpg')
    },
    [ANNIVERSARY_GIFT]:{
        'image': getImgUrl('items/gift.jpg')
    },
    [COFFEE_THERMOS]:{
        'image': getImgUrl('items/coffee_thermos.jpg')
    },
    [LUNCHBOX]:{
        'image': getImgUrl('items/lunchbox.jpg')
    },
    [SUPERVITAMIN_BAR]:{
        'image': getImgUrl('items/supervitamin_bar.jpg')
    },
    [LOMBRICK_BAR]:{
        'image': getImgUrl('items/lombrick_bar.jpg')
    },
    [SPACE_POTATO]:{
        'image': getImgUrl('items/space_potato.jpg')
    },
    [PROACTIVE_PUFFED_RICE]:{
        'image': getImgUrl('items/proactive_puffed_rice.jpg')
    },
    [SWEDISH_SOFA]:{
        'image': getImgUrl('items/sofa.jpg')
    },
    [LUMP_OF_COAL]:{
        'image': getImgUrl('items/coal.png')
    },
    [EVIL_COMPASS]:{
        'image': getImgUrl('items/evil_compass.png')
    },
    [SWEDISH_SOFA_KIT]:{
        'image': getImgUrl('items/sofa_kit.png')
    },
    [JUKEBOX_KIT]:{
        'image': getImgUrl('items/jukebox_kit.png')
    },
    [FRUIT_BASKET]:{
        'image': getImgUrl('items/fruit_basket.png')
    },
    [CHEFS_KNIFE]:{
        'image': getImgUrl('items/chefs_knife.png')
    },
    [LUCKY_LIZARO]:{
        'image': getImgUrl('items/lucky_lizaro.png')
    },
    [SPACESHIP_KEYS]:{
        'image': getImgUrl('items/spaceship_keys.png')
    },
    [MULTIPASS]:{
        'image': getImgUrl('items/multipass.png')
    },
    [DEBRIS_PRINTER]:{
        'image': getImgUrl('items/debris_printer.png')
    },
    [ANTIQUE_PERFUME_ITEM]:{
        'image': getImgUrl('items/antique_perfume.png')
    },
    [MEGAPHONE]:{
        'image': getImgUrl('items/speaker.jpg')
    },
    [SHIP_BLANKET]:{
        'image': getImgUrl('items/ship_blanket.png')
    },
    [SCHOOLBOOKS]:{
        'image': getImgUrl('items/schoolbooks.png')
    },
    [RESET_VACCINE]:{
        'image': getImgUrl('items/reset_vaccine.png')
    },
    [TREASURE_HUNT_TABLET]: {
        'image': getImgUrl('items/treasure_hunt_tablet.png')
    },
    [TREASURE_HUNT_DEVICE]: {
        'image': getImgUrl('items/treasure_hunt_device.png')
    },
    [TREASURE_HUNT_PET]: {
        'image': getImgUrl('items/treasure_hunt_pet.png')
    },
    [TREASURE_HUNT_SPACE_CHICKEN]: {
        'image': getImgUrl('items/treasure_hunt_space_chicken.png')
    },
    [TREASURE_HUNT_CHEST_CLOSED]: {
        'image': getImgUrl('items/treasure_hunt_chest_closed.png')
    },
    [TREASURE_HUNT_CHEST_OPENED]: {
        'image': getImgUrl('items/treasure_hunt_chest_opened.png')
    }
};
