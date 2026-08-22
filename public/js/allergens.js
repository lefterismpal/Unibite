const ALLERGENS = [
  { code: "gluten", label: "Δημητριακά με γλουτένη", icon: "🌾" },
  { code: "crustaceans", label: "Οστρακοειδή", icon: "🦐" },
  { code: "eggs", label: "Αυγά", icon: "🥚" },
  { code: "fish", label: "Ψάρια", icon: "🐟" },
  { code: "peanuts", label: "Αράπικα φιστίκια", icon: "🥜" },
  { code: "soy", label: "Σόγια", icon: "🫘" },
  { code: "milk", label: "Γάλα", icon: "🥛" },
  { code: "nuts", label: "Ξηροί καρποί", icon: "🌰" },
  { code: "celery", label: "Σέλινο", icon: "🥬" },
  { code: "mustard", label: "Μουστάρδα", icon: "🌼" },
  { code: "sesame", label: "Σουσάμι", icon: "⚪" },
  { code: "sulphites", label: "Θειώδη", icon: "🍷" },
  { code: "lupin", label: "Λούπινο", icon: "🌸" },
  { code: "molluscs", label: "Μαλάκια", icon: "🐚" },
];

function allergenByCode(code) {
  return ALLERGENS.find((a) => a.code === code) || { code, label: code, icon: "⚠️" };
}

function allergenLabel(code) {
  return allergenByCode(code).label;
}

function allergenIcon(code) {
  return allergenByCode(code).icon;
}

function allergenChip(code) {
  const tag = document.createElement("span");
  tag.className = "tag";
  const icon = document.createElement("span");
  icon.className = "allergen-icon";
  icon.setAttribute("aria-hidden", "true");
  icon.textContent = allergenIcon(code);
  tag.append(icon, document.createTextNode(allergenLabel(code)));
  return tag;
}
