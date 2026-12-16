/**
 * Categorías principales solicitadas por el cliente
 */
const PRODUCT_CATEGORIES = [
    {
        id: "pork",
        label: "Pork",
        description: "Freshly butchered and frozen Spanish & European pork cuts sourced from accredited suppliers."
    },
    {
        id: "young-bull",
        label: "Young Bull",
        description: "Premium young bull cuts selected for consistent marbling, tenderness and wholesale grading."
    },
    {
        id: "turkey",
        label: "Turkey",
        description: "Year-round supply of whole and portioned premium turkey from trusted partner farms."
    },
    {
        id: "mutton",
        label: "Mutton",
        description: "High-welfare ovine and mutton cuts tailored for manufacturing, wholesale and foodservice."
    },
    {
        id: "otm-beef",
        label: "OTM Beef",
        description: "Over Thirty Months (OTM) beef cuts, traditional primals and custom processing grades."
    },
    {
        id: "pulled-meats",
        label: "Pulled Meats",
        description: "Slow-cooked pulled meat selections prepared for retail, hospitality and food manufacturing."
    },
    {
        id: "piglets",
        label: "Piglets",
        description: "Authentic Spanish suckling piglets (cochinillo) available whole or portioned."
    },
    {
        id: "cooked-ribs",
        label: "Cooked Ribs",
        description: "Tender, slow-cooked ribs prepared to specification for quick finishing and consistent quality."
    }
];

/**
 * Catálogo de productos de Barcino Meats
 * Cada elemento tiene:
 * - id: Identificador único
 * - category: ID de la categoría (pork, young-bull, turkey, mutton, otm-beef, pulled-meats, piglets, cooked-ribs)
 * - title: Nombre del corte / producto
 * - description: Breve descripción visible debajo de la miniatura
 * - thumb: Foto real en miniatura que se muestra directamente en la cuadrícula
 * - gallery: Lista de fotos reales en alta resolución para ampliar y hacer slide en el modal
 */
const PRODUCTS = [
    {
        id: "belly-bone-in-rind-on",
        category: "pork",
        title: "Belly Bone in Rind On (Panceta con Hueso y Piel)",
        description: "Bone-in pork belly with skin on · Fresh & Frozen",
        thumb: "assets/img/products/pork/01_bellybone/bellyBoneRindOn.jpg",
        gallery: [
            "assets/img/products/pork/01_bellybone/bellyBoneRindOn.jpg",
            "assets/img/products/pork/01_bellybone/bellyBoneRindOn2.jpg",
            "assets/img/products/pork/01_bellybone/bellyBoneRindOn3.jpg",
            "assets/img/products/pork/01_bellybone/bellyBoneRindOn4.jpg",
            "assets/img/products/pork/01_bellybone/bellyBoneRindOn5.jpg",
            "assets/img/products/pork/01_bellybone/bellyBoneRindOn6.jpg"
        ]
    },
    {
        id: "boneless-collar",
        category: "pork",
        title: "Boneless Collar (Aguja sin Hueso)",
        description: "Trimmed boneless pork collar · Fresh & Frozen",
        thumb: "assets/img/products/pork/02_boneless/bonelesscollar.jpg",
        gallery: [
            "assets/img/products/pork/02_boneless/bonelesscollar.jpg",
            "assets/img/products/pork/02_boneless/bonelesscollar2.jpg",
            "assets/img/products/pork/02_boneless/bonelesscollar3.jpg"
        ]
    },
    {
        id: "boneless-pork-belly-without-skin",
        category: "pork",
        title: "Boneless Pork Belly Without Skin (Panceta sin Hueso ni Piel)",
        description: "Rindless, boneless pork belly cut · Fresh & Frozen",
        thumb: "assets/img/products/pork/03_bonelessPorkBellyWithoutSkin/bonelessPorkBellyWithoutSkin-1.jpg",
        gallery: [
            "assets/img/products/pork/03_bonelessPorkBellyWithoutSkin/bonelessPorkBellyWithoutSkin-1.jpg",
            "assets/img/products/pork/03_bonelessPorkBellyWithoutSkin/bonelessPorkBellyWithoutSkin-2.jpg",
            "assets/img/products/pork/03_bonelessPorkBellyWithoutSkin/bonelessPorkBellyWithoutSkin-3.jpg"
        ]
    },
    {
        id: "slipper",
        category: "pork",
        title: "Slipper / Boomerang (Corte de Jamón / Boomerang)",
        description: "Specialty pork cut trimmed to specification",
        thumb: "assets/img/products/pork/04_boomerang/boomerang.jpg",
        gallery: [
            "assets/img/products/pork/04_boomerang/boomerang.jpg",
            "assets/img/products/pork/04_boomerang/boomerang2.jpg"
        ]
    },
    {
        id: "ham-4d-tunnel-boned-with-fat-cover",
        category: "pork",
        title: "Ham 4D Tunnel Boned With Fat Cover (Jamón 4D Deshuesado con Grasa)",
        description: "4D tunnel-boned pork leg with external fat cover",
        thumb: "assets/img/products/pork/05_ham4d/ham4dtunnelbonedwithfatcover-1.jpg",
        gallery: [
            "assets/img/products/pork/05_ham4d/ham4dtunnelbonedwithfatcover-1.jpg",
            "assets/img/products/pork/05_ham4d/ham4dtunnelbonedwithfatcover-4.jpg",
            "assets/img/products/pork/05_ham4d/ham4dtunnelbonedwithfatcover-5.jpg"
        ]
    },
    {
        id: "horse-shoe",
        category: "pork",
        title: "Horse Shoe (Jamón Herradura)",
        description: "Horseshoe gammon / pork leg cut · Export grade",
        thumb: "assets/img/products/pork/06_horseshoe/horseshoe-1.jpg",
        gallery: [
            "assets/img/products/pork/06_horseshoe/horseshoe-1.jpg",
            "assets/img/products/pork/06_horseshoe/horseshoe-2.jpg",
            "assets/img/products/pork/06_horseshoe/horseshoe-3.jpg"
        ]
    },
    {
        id: "loin-rindless",
        category: "pork",
        title: "Loin Rindless (Lomo Deshuesado sin Piel)",
        description: "Boneless, skinless pork loin primal cut",
        thumb: "assets/img/products/pork/07_loinRindless/loinrindless-1.jpg",
        gallery: [
            "assets/img/products/pork/07_loinRindless/loinrindless-1.jpg",
            "assets/img/products/pork/07_loinRindless/loinrindless-2.jpg",
            "assets/img/products/pork/07_loinRindless/loinrindless-3.jpg"
        ]
    },
    {
        id: "3d-shoulder",
        category: "pork",
        title: "3D Shoulder, Boneless With Fat (Paleta 3D sin Hueso y Grasa)",
        description: "Pork shoulder cut with fat cover · Fresh & Frozen",
        thumb: "assets/img/products/pork/08_pala4d/bone-inPorkShoulderWithFat-1.jpg",
        gallery: [
            "assets/img/products/pork/08_pala4d/bone-inPorkShoulderWithFat-1.jpg",
            "assets/img/products/pork/08_pala4d/bone-inPorkShoulderWithFat-2.jpg",
            "assets/img/products/pork/08_pala4d/bone-inPorkShoulderWithFat-3.jpg"
        ]
    },
    {
        id: "ham-4d-tunnel-boned-rindless",
        category: "pork",
        title: "Ham 4D Tunnel Boned Rindless (Jamón 4D Túnel sin Piel)",
        description: "4D tunnel-boned rindless pork leg · Fresh & Frozen",
        thumb: "assets/img/products/pork/10_porkLoinWithoutskin/porkLoinWithoutSkin-1.jpg",
        gallery: [
            "assets/img/products/pork/10_porkLoinWithoutskin/porkLoinWithoutSkin-1.jpg",
            "assets/img/products/pork/10_porkLoinWithoutskin/porkLoinWithoutSkin-2.jpg",
            "assets/img/products/pork/10_porkLoinWithoutskin/porkLoinWithoutSkin-3.jpg",
            "assets/img/products/pork/11_porkLoinWithSkin/porkLoinWithSkin-1.jpg",
            "assets/img/products/pork/11_porkLoinWithSkin/porkLoinWithSkin-2.jpg",
            "assets/img/products/pork/11_porkLoinWithSkin/porkLoinWithSkin-3.jpg"
        ]
    },
    {
        id: "pork-neck",
        category: "pork",
        title: "Pork Neck (Cuello / Aguja de Cerdo)",
        description: "Well-marbled pork neck primal cut",
        thumb: "assets/img/products/pork/12_porkneck/porkneck.jpg",
        gallery: [
            "assets/img/products/pork/12_porkneck/porkneck.jpg",
            "assets/img/products/pork/12_porkneck/porkneck2.jpg"
        ]
    },
    {
        id: "rind-on-back",
        category: "pork",
        title: "Rind On Back (Back con Piel)",
        description: "Pork back cut with skin on · Export quality",
        thumb: "assets/img/products/pork/13_rindOnBack/rindOnBack-1.jpg",
        gallery: [
            "assets/img/products/pork/13_rindOnBack/rindOnBack-1.jpg",
            "assets/img/products/pork/13_rindOnBack/rindOnBack-2.jpg",
            "assets/img/products/pork/13_rindOnBack/rindOnBack-4.jpg"
        ]
    },
    {
        id: "skinless-back",
        category: "pork",
        title: "Skinless Back (Back sin Piel)",
        description: "Trimmed rindless pork back cut",
        thumb: "assets/img/products/pork/14_skinless back/skinless-back_1.jpg",
        gallery: [
            "assets/img/products/pork/14_skinless back/skinless-back_1.jpg",
            "assets/img/products/pork/14_skinless back/skinless-back_2.jpg",
            "assets/img/products/pork/14_skinless back/skinless-back_3.jpg"
        ]
    },
    {
        id: "tenderloin",
        category: "pork",
        title: "Tenderloin (Solomillo)",
        description: "Whole trimmed pork tenderloin fillet",
        thumb: "assets/img/products/pork/15_tenderloin/tenderloin-2.jpg",
        gallery: [
            "assets/img/products/pork/15_tenderloin/tenderloin-2.jpg",
            "assets/img/products/pork/15_tenderloin/tenderloin-3.jpg",
            "assets/img/products/pork/15_tenderloin/tenderloin-4.jpg"
        ]
    },

    /* ==========================================================================
       YOUNG BULL (Añojo / Ternera Joven)
       ========================================================================== */
    {
        id: "young-bull-ribeye",
        category: "young-bull",
        title: "Ribeye / Cube Roll (Lomo Alto)",
        description: "Premium young bull ribeye selected for exceptional marbling and tenderness · Fresh & Frozen",
        thumb: "assets/img/products/young-bull/young-bull-ribeye-1.jpg",
        gallery: [
            "assets/img/products/young-bull/young-bull-ribeye-1.jpg",
            "assets/img/products/young-bull/young-bull-ribeye-2.jpg",
            "assets/img/products/young-bull/young-bull-ribeye-3.jpg",
            "assets/img/products/young-bull/young-bull-ribeye-4.jpg"
        ]
    },
    {
        id: "young-bull-knuckle",
        category: "young-bull",
        title: "Knuckle / Thick Flank (Babilla)",
        description: "Lean, boneless young bull knuckle trimmed to premium wholesale grade · Fresh & Frozen",
        thumb: "assets/img/products/young-bull/young-bull-knuckle.jpg",
        gallery: [
            "assets/img/products/young-bull/young-bull-knuckle.jpg"
        ]
    },
    {
        id: "young-bull-striploin",
        category: "young-bull",
        title: "Striploin / Sirloin (Lomo Bajo)",
        description: "Prime young bull striploin with consistent fat cover and balanced marbling · Fresh & Frozen",
        thumb: "assets/img/products/young-bull/young-bull-striploin-1.jpg",
        gallery: [
            "assets/img/products/young-bull/young-bull-striploin-1.jpg",
            "assets/img/products/young-bull/young-bull-striploin-2.jpg"
        ]
    },
    {
        id: "young-bull-chuck",
        category: "young-bull",
        title: "Chuck / Neck Roll (Aguja)",
        description: "Flavorful boneless young bull chuck cut ideal for braising and roasting · Fresh & Frozen",
        thumb: "assets/img/products/young-bull/young-bull-chuck-1.jpg",
        gallery: [
            "assets/img/products/young-bull/young-bull-chuck-1.jpg",
            "assets/img/products/young-bull/young-bull-chuck-2.jpg"
        ]
    },
    {
        id: "young-bull-brisket",
        category: "young-bull",
        title: "Brisket Point End (Pecho)",
        description: "Point end beef brisket with natural fat cover for smoking and slow roasting · Fresh & Frozen",
        thumb: "assets/img/products/young-bull/young-bull-brisket-point-end.jpg",
        gallery: [
            "assets/img/products/young-bull/young-bull-brisket-point-end.jpg"
        ]
    },
    {
        id: "young-bull-heel-muscle",
        category: "young-bull",
        title: "Heel Muscle / Shank (Morcillo / Jarrete)",
        description: "Gelatin-rich young bull shank cut perfect for traditional stews and braises · Fresh & Frozen",
        thumb: "assets/img/products/young-bull/young-bull-heel-muscle.jpg",
        gallery: [
            "assets/img/products/young-bull/young-bull-heel-muscle.jpg"
        ]
    },

    /* ==========================================================================
       OTM BEEF (Over Thirty Months)
       ========================================================================== */
    {
        id: "otm-topside",
        category: "otm-beef",
        title: "Topside / Inside Round (Tapa)",
        description: "Lean, boneless OTM beef topside primal cut · Fresh & Frozen",
        thumb: "assets/img/products/otm-beef/7 - Tapa.jpg",
        gallery: [
            "assets/img/products/otm-beef/7 - Tapa.jpg",
            "assets/img/products/otm-beef/topside_02.jpg?v=3",
            "assets/img/products/otm-beef/topside_03.jpg?v=3"
        ]
    },
    {
        id: "otm-knuckle",
        category: "otm-beef",
        title: "Knuckle / Thick Flank (Babilla)",
        description: "Well-trimmed boneless OTM beef knuckle · Fresh & Frozen",
        thumb: "assets/img/products/otm-beef/8 - Babilla.jpg",
        gallery: [
            "assets/img/products/otm-beef/8 - Babilla.jpg"
        ]
    },
    {
        id: "otm-rump",
        category: "otm-beef",
        title: "Rump with Cap & Tail (Cadera)",
        description: "Full beef rump primal with cap and tail · Export grade",
        thumb: "assets/img/products/otm-beef/9 - Cadera con rabillo y tapilla.jpg",
        gallery: [
            "assets/img/products/otm-beef/9 - Cadera con rabillo y tapilla.jpg"
        ]
    },
    {
        id: "otm-silverside-flat",
        category: "otm-beef",
        title: "Outside Flat (Contra sin Redondo)",
        description: "Boneless OTM beef silverside flat primal · Fresh & Frozen",
        thumb: "assets/img/products/otm-beef/19 - Contra sin redondo.jpg",
        gallery: [
            "assets/img/products/otm-beef/19 - Contra sin redondo.jpg"
        ]
    },
    {
        id: "otm-boneless-loin-3-ribs",
        category: "otm-beef",
        title: "Boneless Loin 3 Ribs (Lomo sin Hueso)",
        description: "Carefully marbled boneless beef striploin cut · Fresh & Frozen",
        thumb: "assets/img/products/otm-beef/31 - Lomo sin hueso 3 costillas.jpg",
        gallery: [
            "assets/img/products/otm-beef/31 - Lomo sin hueso 3 costillas.jpg"
        ]
    },
    {
        id: "otm-entrecote",
        category: "otm-beef",
        title: "Entrecôte / Ribeye (Entrecot)",
        description: "Selected tender beef ribeye primal cut · Fresh & Frozen",
        thumb: "assets/img/products/otm-beef/33 - Entrecot.jpg",
        gallery: [
            "assets/img/products/otm-beef/33 - Entrecot.jpg"
        ]
    },
    {
        id: "otm-chuck",
        category: "otm-beef",
        title: "Chuck / Neck (Aguja)",
        description: "Flavorful boneless beef chuck roll cut for roasting and manufacturing",
        thumb: "assets/img/products/otm-beef/45 - Aguja.jpg",
        gallery: [
            "assets/img/products/otm-beef/45 - Aguja.jpg"
        ]
    },
    {
        id: "otm-beef-chuck",
        category: "otm-beef",
        title: "Beef Chuck",
        description: "Boneless OTM beef chuck primal cut · Fresh & Frozen",
        thumb: "assets/img/products/otm-beef/beefChuck.jpg",
        gallery: [
            "assets/img/products/otm-beef/beefChuck.jpg"
        ]
    },
    {
        id: "otm-brisket",
        category: "otm-beef",
        title: "Brisket (Pecho)",
        description: "Deep-flavored beef brisket primal for smoking, curing and slow cooking",
        thumb: "assets/img/products/otm-beef/50 - Pecho.jpg",
        gallery: [
            "assets/img/products/otm-beef/50 - Pecho.jpg"
        ]
    },

    /* ==========================================================================
       PIGLETS (Authentic Spanish Suckling Pig / Cochinillo)
       ========================================================================== */
    {
        id: "piglet-whole-fresh",
        category: "piglets",
        title: "Whole Suckling Pig (Cochinillo Entero)",
        description: "Authentic whole Spanish suckling pig · Fresh & Vacuum Packed",
        thumb: "assets/img/products/piglets/Fresco/suckling-pig-whole-fresh.jpg",
        gallery: [
            "assets/img/products/piglets/Fresco/suckling-pig-whole-fresh.jpg",
            "assets/img/products/piglets/Fresco/suckling-pig-whole-vacuum-packed.jpg"
        ]
    },
    {
        id: "piglet-forequarter-fresh",
        category: "piglets",
        title: "Suckling Pig Forequarter (Cuarto Delantero)",
        description: "Fresh portioned suckling pig forequarter · Ready for oven roasting",
        thumb: "assets/img/products/piglets/Fresco/suckling-pig-forequarter-fresh.jpg",
        gallery: [
            "assets/img/products/piglets/Fresco/suckling-pig-forequarter-fresh.jpg",
            "assets/img/products/piglets/Fresco/suckling-pig-forequarter-packed-1.jpg",
            "assets/img/products/piglets/Fresco/suckling-pig-forequarter-packed-2.jpg"
        ]
    },
    {
        id: "piglet-rack-fresh",
        category: "piglets",
        title: "Suckling Pig Rack / Ribs (Carré)",
        description: "Tender suckling pig rack rib primal · Vacuum packed",
        thumb: "assets/img/products/piglets/Fresco/suckling-pig-rack-packed-1.jpg",
        gallery: [
            "assets/img/products/piglets/Fresco/suckling-pig-rack-packed-1.jpg",
            "assets/img/products/piglets/Fresco/suckling-pig-rack-packed-2.jpg"
        ]
    },
    {
        id: "piglet-shanks-fresh",
        category: "piglets",
        title: "Suckling Pig Hind Shanks (Jamoncitos)",
        description: "Fresh portioned suckling pig hind shanks / mini hams",
        thumb: "assets/img/products/piglets/Fresco/suckling-pig-hind-shanks-fresh.jpg",
        gallery: [
            "assets/img/products/piglets/Fresco/suckling-pig-hind-shanks-fresh.jpg",
            "assets/img/products/piglets/Fresco/suckling-pig-hind-shanks-packed.jpg"
        ]
    },
    {
        id: "piglet-shoulders-fresh",
        category: "piglets",
        title: "Suckling Pig Shoulders (Paletillas)",
        description: "Fresh whole suckling pig shoulders trimmed for gourmet presentation",
        thumb: "assets/img/products/piglets/Fresco/suckling-pig-shoulders-fresh.jpg",
        gallery: [
            "assets/img/products/piglets/Fresco/suckling-pig-shoulders-fresh.jpg"
        ]
    },
    {
        id: "piglet-mask-fresh",
        category: "piglets",
        title: "Suckling Pig Mask (Careta)",
        description: "Cleaned fresh suckling pig mask / head cut for traditional recipes",
        thumb: "assets/img/products/piglets/Fresco/suckling-pig-mask-fresh.jpg",
        gallery: [
            "assets/img/products/piglets/Fresco/suckling-pig-mask-fresh.jpg"
        ]
    },
    {
        id: "piglet-whole-pre-roasted",
        category: "piglets",
        title: "Pre-Roasted Whole Suckling Pig (Cochinillo Asado Entero)",
        description: "Slow pre-roasted authentic suckling pig · Crispy skin in 50 minutes",
        thumb: "assets/img/products/piglets/Preasado/Packaging/suckling-pig-whole-roasted-pack.jpg",
        gallery: [
            "assets/img/products/piglets/Preasado/Packaging/suckling-pig-whole-roasted-pack.jpg",
            "assets/img/products/piglets/Preasado/Producto/suckling-pig-whole-roasted-vacuum.jpg"
        ]
    },
    {
        id: "piglet-half-pre-roasted",
        category: "piglets",
        title: "Pre-Roasted Half Suckling Pig (Medio Cochinillo Asado)",
        description: "Slow-cooked half suckling pig in natural juices · 5 servings",
        thumb: "assets/img/products/piglets/Preasado/Packaging/suckling-pig-half-roasted-pack.jpg",
        gallery: [
            "assets/img/products/piglets/Preasado/Packaging/suckling-pig-half-roasted-pack.jpg",
            "assets/img/products/piglets/Preasado/Producto/suckling-pig-half-roasted-vacuum.jpg"
        ]
    },
    {
        id: "piglet-quarter-pre-roasted",
        category: "piglets",
        title: "Pre-Roasted Suckling Pig Quarter (Cuarto Asado)",
        description: "Pre-roasted suckling pig quarter cut · Crispy & juicy in 30 minutes",
        thumb: "assets/img/products/piglets/Preasado/Packaging/suckling-pig-quarter-roasted-pack.jpg",
        gallery: [
            "assets/img/products/piglets/Preasado/Packaging/suckling-pig-quarter-roasted-pack.jpg",
            "assets/img/products/piglets/Preasado/Packaging/suckling-pig-quarter-roasted-ambient.jpg",
            "assets/img/products/piglets/Preasado/Producto/suckling-pig-quarter-roasted-vacuum.jpg"
        ]
    },
    {
        id: "piglet-shank-pre-roasted",
        category: "piglets",
        title: "Pre-Roasted Suckling Pig Shank (Jamoncito Asado)",
        description: "Individual pre-roasted suckling pig portion · Ready in oven or air fryer",
        thumb: "assets/img/products/piglets/Preasado/Packaging/suckling-pig-shank-roasted-pack.jpg",
        gallery: [
            "assets/img/products/piglets/Preasado/Packaging/suckling-pig-shank-roasted-pack.jpg",
            "assets/img/products/piglets/Preasado/Producto/suckling-pig-shank-roasted-vacuum.jpg"
        ]
    },
    {
        id: "piglet-roti-pre-roasted",
        category: "piglets",
        title: "Pre-Roasted Boneless Suckling Pig Rôti (Roti Asado)",
        description: "100% boneless rolled suckling pig rôti · Easy slicing & consistent portions",
        thumb: "assets/img/products/piglets/Preasado/Packaging/suckling-pig-roti-roasted-pack-1.jpg",
        gallery: [
            "assets/img/products/piglets/Preasado/Packaging/suckling-pig-roti-roasted-pack-1.jpg",
            "assets/img/products/piglets/Preasado/Packaging/suckling-pig-roti-roasted-pack-2.jpg",
            "assets/img/products/piglets/Preasado/Packaging/suckling-pig-roti-roasted-ambient.jpg",
            "assets/img/products/piglets/Preasado/Producto/suckling-pig-roti-roasted-vacuum.jpg",
            "assets/img/products/piglets/Preasado/Producto/suckling-pig-roti-roasted-vacuum-ambient.jpg"
        ]
    },
    {
        id: "piglet-cochifrito-pre-roasted",
        category: "piglets",
        title: "Pre-Roasted Suckling Pig Cochifrito (Cochifrito Asado)",
        description: "Hand-cut suckling pig bites · Ultra-crispy tapas ready in 5 minutes",
        thumb: "assets/img/products/piglets/Preasado/Packaging/suckling-pig-cochifrito-pack.jpg",
        gallery: [
            "assets/img/products/piglets/Preasado/Packaging/suckling-pig-cochifrito-pack.jpg",
            "assets/img/products/piglets/Preasado/Producto/suckling-pig-cochifrito-vacuum.jpg"
        ]
    },
    {
        id: "piglet-chips-pre-roasted",
        category: "piglets",
        title: "Pre-Roasted Suckling Pig Chips (Chips de Cochinillo)",
        description: "Gourmet crispy suckling pig crackling chips for appetizers & snacking",
        thumb: "assets/img/products/piglets/Preasado/Packaging/suckling-pig-chips-pack.jpg",
        gallery: [
            "assets/img/products/piglets/Preasado/Packaging/suckling-pig-chips-pack.jpg",
            "assets/img/products/piglets/Preasado/Producto/suckling-pig-chips-vacuum.jpg"
        ]
    },
    {
        id: "piglet-can-pre-roasted",
        category: "piglets",
        title: "Suckling Pig Roast ¡Al Momento! (Lata)",
        description: "Ambient shelf-stable gourmet suckling pig confit roast in a can",
        thumb: "assets/img/products/piglets/Preasado/Packaging/suckling-pig-roast-can-pack.jpg",
        gallery: [
            "assets/img/products/piglets/Preasado/Packaging/suckling-pig-roast-can-pack.jpg",
            "assets/img/products/piglets/Preasado/Producto/suckling-pig-roast-can-open.jpg"
        ]
    },

    /* ==========================================================================
       PULLED MEATS & PREPARED SPECIALTIES (Carnes Deshilachadas y Elaborados)
       ========================================================================== */
    {
        id: "pulled-pork",
        category: "pulled-meats",
        title: "Slow-Cooked Pulled Pork (Cerdo Deshilachado)",
        description: "Tender, slow-cooked shredded pork for burgers, tacos & catering · Manufacturer: <b>Intermeat</b>",
        thumb: "assets/img/products/intermeat/pulled-pork.jpg",
        gallery: [
            "assets/img/products/intermeat/pulled-pork.jpg"
        ],
        manufacturer: "Intermeat"
    },
    {
        id: "pulled-chicken",
        category: "pulled-meats",
        title: "Slow-Cooked Pulled Chicken (Pollo Deshilachado)",
        description: "Slow-cooked seasoned shredded chicken breast & thigh for foodservice · Manufacturer: <b>Intermeat</b>",
        thumb: "assets/img/products/intermeat/pulled-chicken.jpg",
        gallery: [
            "assets/img/products/intermeat/pulled-chicken.jpg"
        ],
        manufacturer: "Intermeat"
    },
    {
        id: "chicken-kebab",
        category: "pulled-meats",
        title: "Chicken Kebab Slices (Kebab de Pollo)",
        description: "Roasted and seasoned sliced chicken kebab meat for wraps & street food · Manufacturer: <b>Intermeat</b>",
        thumb: "assets/img/products/intermeat/chicken-kebab.jpg",
        gallery: [
            "assets/img/products/intermeat/chicken-kebab.jpg"
        ],
        manufacturer: "Intermeat"
    },
    {
        id: "pepperoni-slices",
        category: "pulled-meats",
        title: "Pepperoni Slices (Pepperoni / Embutido Curado)",
        description: "Cured and spiced pork pepperoni slices for pizza, foodservice and retail · Manufacturer: <b>Intermeat</b>",
        thumb: "assets/img/products/intermeat/pepperoni.jpg",
        gallery: [
            "assets/img/products/intermeat/pepperoni.jpg"
        ],
        manufacturer: "Intermeat"
    },
    {
        id: "minced-beef",
        category: "pulled-meats",
        title: "Minced Beef (Carne Picada de Vacuno)",
        description: "Premium minced beef prepared to specification · Fresh & Frozen wholesale · Manufacturer: <b>Intermeat</b>",
        thumb: "assets/img/products/intermeat/mince-beef.jpg",
        gallery: [
            "assets/img/products/intermeat/mince-beef.jpg"
        ],
        manufacturer: "Intermeat"
    }
];
