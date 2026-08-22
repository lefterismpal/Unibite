const ALLERGENS = [
  { code: "gluten", label: "Δημητριακά με γλουτένη" },
  { code: "crustaceans", label: "Οστρακοειδή" },
  { code: "eggs", label: "Αυγά" },
  { code: "fish", label: "Ψάρια" },
  { code: "peanuts", label: "Αράπικα φιστίκια" },
  { code: "soy", label: "Σόγια" },
  { code: "milk", label: "Γάλα" },
  { code: "nuts", label: "Ξηροί καρποί" },
  { code: "celery", label: "Σέλινο" },
  { code: "mustard", label: "Μουστάρδα" },
  { code: "sesame", label: "Σουσάμι" },
  { code: "sulphites", label: "Θειώδη" },
  { code: "lupin", label: "Λούπινο" },
  { code: "molluscs", label: "Μαλάκια" },
];

function allergenLabel(code) {
  return (ALLERGENS.find((a) => a.code === code) || { label: code }).label;
}
