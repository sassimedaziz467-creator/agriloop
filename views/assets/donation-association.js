(() => {
  const associationSelect = document.getElementById("id_association");
  const productSelect = document.getElementById("produit");
  const searchButton = document.getElementById("show-matching-associations");
  const chooseBestButton = document.getElementById("choose-best-association");
  const results = document.getElementById("matching-associations");
  const recipientData = document.getElementById("donation-recipient-data");

  if (!associationSelect || !productSelect) {
    return;
  }

  if (searchButton && chooseBestButton && results && recipientData) {
    const data = JSON.parse(recipientData.textContent || "{}");
    const productsByAssociation = data.productsByAssociation || {};
    const needs = Array.isArray(data.needs) ? data.needs : [];
    const quantityInput = document.getElementById("quantite");
    const pickupDateInput = document.getElementById("date_retrait");
    const numberFormat = new Intl.NumberFormat("fr-FR", {
      maximumFractionDigits: 1,
    });
    const allProducts = Array.from(
      new Map(
        Object.values(productsByAssociation)
          .flat()
          .map((product) => [product.toLocaleLowerCase("fr"), product])
      ).values()
    ).sort((left, right) => left.localeCompare(right, "fr"));

    function updateProductOptions() {
      const currentProduct = productSelect.value;
      productSelect.replaceChildren(
        new Option(
          allProducts.length
            ? "Choisir un produit demande..."
            : "Aucun produit disponible actuellement",
          ""
        )
      );
      allProducts.forEach((product) => {
        productSelect.add(new Option(product, product));
      });
      productSelect.disabled = allProducts.length === 0;

      if (currentProduct && !allProducts.includes(currentProduct)) {
        productSelect.add(
          new Option(`${currentProduct} — a revalider`, currentProduct, true, true)
        );
      } else if (currentProduct) {
        productSelect.value = currentProduct;
      }
    }

    needs.forEach((need) => {
      need.available_kg = Math.max(
        0,
        Math.min(
          Number(need.quantite_restante_kg) || 0,
          Number(need.capacite_mensuelle_kg) || 0
        )
      );
    });

    function quantityRequested() {
      const quantity = Number.parseFloat(
        String(quantityInput?.value || "").replace(",", ".")
      );
      return Number.isFinite(quantity) && quantity > 0 ? quantity : 0;
    }

    function pickupIsThisMonth() {
      const pickupMonth = pickupDateInput?.value.slice(0, 7) || "";
      const today = new Date();
      const currentMonth = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, "0")}`;
      return !pickupMonth || pickupMonth === currentMonth;
    }

    function canReceive(need, requestedKg, isCurrentMonth) {
      if (requestedKg === 0) {
        return true;
      }
      if (requestedKg > (Number(need.quantite_restante_kg) || 0)) {
        return false;
      }
      const availableKg = isCurrentMonth
        ? need.available_kg
        : Math.min(
            Number(need.quantite_restante_kg) || 0,
            Number(need.capacite_totale_kg) || 0
          );
      return requestedKg <= availableKg;
    }

    function rankedNeeds(product, requestedKg, isCurrentMonth) {
      return needs
        .filter((need) => need.produit.toLocaleLowerCase("fr") === product)
        .sort((left, right) => {
          const leftFits = canReceive(left, requestedKg, isCurrentMonth);
          const rightFits = canReceive(right, requestedKg, isCurrentMonth);
          if (leftFits !== rightFits) {
            return leftFits ? -1 : 1;
          }
          const leftCapacity = isCurrentMonth
            ? left.available_kg
            : Math.min(
                Number(left.quantite_restante_kg) || 0,
                Number(left.capacite_totale_kg) || 0
              );
          const rightCapacity = isCurrentMonth
            ? right.available_kg
            : Math.min(
                Number(right.quantite_restante_kg) || 0,
                Number(right.capacite_totale_kg) || 0
              );
          if (rightCapacity !== leftCapacity) {
            return rightCapacity - leftCapacity;
          }
          return left.association_nom.localeCompare(right.association_nom, "fr");
        });
    }

    function updateAssociationOptions(clearSelection) {
      const previousAssociation = clearSelection ? "" : associationSelect.value;
      const product = productSelect.value.trim().toLocaleLowerCase("fr");
      const matches = needs
        .filter((need) => need.produit.toLocaleLowerCase("fr") === product)
        .sort((left, right) => {
          if (right.available_kg !== left.available_kg) {
            return right.available_kg - left.available_kg;
          }
          return left.association_nom.localeCompare(right.association_nom, "fr");
        });

      associationSelect.replaceChildren(
        new Option(
          product ? "Choisir une association recommandee..." : "Choisissez d'abord un produit...",
          ""
        )
      );
      matches.forEach((need) => {
        associationSelect.add(
          new Option(
            `${need.association_nom} · ${need.association_ville} — ${numberFormat.format(need.available_kg)} kg libres ce mois-ci`,
            String(need.association_id)
          )
        );
      });
      associationSelect.disabled = !product || matches.length === 0;
      associationSelect.value = matches.some(
        (need) => String(need.association_id) === previousAssociation
      )
        ? previousAssociation
        : "";
    }

    function renderMatchingAssociations() {
      const product = productSelect.value.trim().toLocaleLowerCase("fr");
      results.replaceChildren();

      if (!product) {
        const message = document.createElement("p");
        message.textContent = "Choisissez d'abord le produit que vous souhaitez donner.";
        results.append(message);
        return;
      }

      const requestedKg = quantityRequested();
      const pickupIsCurrentMonth = pickupIsThisMonth();
      const matches = rankedNeeds(product, requestedKg, pickupIsCurrentMonth);

      if (matches.length === 0) {
        const message = document.createElement("p");
        message.textContent = "Aucune association active ne demande actuellement ce produit.";
        results.append(message);
        return;
      }

      const heading = document.createElement("p");
      heading.className = "recipient-results-heading";
      heading.textContent = requestedKg > 0
        ? `${matches.length} association${matches.length > 1 ? "s" : ""} trouvee${matches.length > 1 ? "s" : ""} · ${numberFormat.format(requestedKg)} kg demandes`
        : `${matches.length} association${matches.length > 1 ? "s" : ""} demande${matches.length > 1 ? "nt" : ""} ce produit`;
      results.append(heading);

      matches.forEach((need, index) => {
        const card = document.createElement("article");
        card.className = `recipient-card${index === 0 ? " is-recommended" : ""}`;

        const details = document.createElement("div");
        details.className = "recipient-details";
        if (index === 0) {
          const recommendation = document.createElement("span");
          recommendation.className = "recipient-recommendation";
          recommendation.textContent = "Meilleur accueil";
          details.append(recommendation);
        }

        const name = document.createElement("strong");
        name.textContent = need.association_nom;
        const city = document.createElement("small");
        city.textContent = need.association_ville;
        const capacity = document.createElement("p");
        capacity.className = "recipient-capacity";
        capacity.textContent =
          `${numberFormat.format(need.available_kg)} kg disponibles ce mois-ci · ` +
          `${numberFormat.format(need.quantite_restante_kg)} kg encore recherches`;

        const totalNeed = Number(need.quantite_demandee_kg) || 0;
        const remainingNeed = Number(need.quantite_restante_kg) || 0;
        const coveredPercent = totalNeed > 0
          ? Math.min(100, Math.max(0, Math.round(((totalNeed - remainingNeed) / totalNeed) * 100)))
          : 0;
        const progressLabel = document.createElement("div");
        progressLabel.className = "recipient-progress-label";
        progressLabel.textContent = `Besoin couvert · ${coveredPercent} %`;
        const progress = document.createElement("div");
        progress.className = "recipient-progress";
        progress.setAttribute("role", "progressbar");
        progress.setAttribute("aria-label", `Besoin couvert a ${coveredPercent} pour cent`);
        progress.setAttribute("aria-valuemin", "0");
        progress.setAttribute("aria-valuemax", "100");
        progress.setAttribute("aria-valuenow", String(coveredPercent));
        const progressBar = document.createElement("span");
        progressBar.style.width = `${coveredPercent}%`;
        progress.append(progressBar);
        const capacityNote = document.createElement("small");
        capacityNote.className = "recipient-capacity-note";
        capacityNote.textContent =
          "Capacite estimee pour le mois en cours; la date choisie sera reverifiee a l'envoi.";
        details.append(name, city, capacity, capacityNote, progressLabel, progress);

        const chooseButton = document.createElement("button");
        chooseButton.type = "button";
        chooseButton.className = "button secondary";
        chooseButton.disabled = !canReceive(need, requestedKg, pickupIsCurrentMonth);
        chooseButton.textContent = chooseButton.disabled
          ? "Capacite insuffisante"
          : "Choisir cette association";
        if (chooseButton.disabled) {
          const capacityMessage = document.createElement("small");
          capacityMessage.className = "recipient-capacity-warning";
          capacityMessage.textContent =
            `Cette association ne peut pas recevoir cette quantite a la date choisie. Reduisez la quantite ou choisissez une autre date.`;
          details.append(capacityMessage);
        }
        chooseButton.addEventListener("click", () => {
          associationSelect.value = String(need.association_id);
          associationSelect.dispatchEvent(new Event("change", { bubbles: true }));
          results.hidden = true;
          searchButton.setAttribute("aria-expanded", "false");
          associationSelect.focus();
        });

        card.append(details, chooseButton);
        results.append(card);
      });
    }

    function showMatcherMessage(message) {
      const content = document.createElement("p");
      content.textContent = message;
      results.replaceChildren(content);
      results.hidden = false;
      searchButton.setAttribute("aria-expanded", "true");
    }

    function chooseBestRecipient() {
      const product = productSelect.value.trim().toLocaleLowerCase("fr");
      if (!product) {
        showMatcherMessage("Choisissez d'abord le produit que vous souhaitez donner.");
        productSelect.focus();
        return;
      }

      const requestedKg = quantityRequested();
      if (requestedKg === 0) {
        showMatcherMessage("Indiquez la quantite a donner pour trouver une association qui peut la recevoir.");
        quantityInput?.focus();
        return;
      }

      const pickupIsCurrentMonth = pickupIsThisMonth();
      const bestMatch = rankedNeeds(product, requestedKg, pickupIsCurrentMonth)
        .find((need) => canReceive(need, requestedKg, pickupIsCurrentMonth));
      if (!bestMatch) {
        showMatcherMessage("Aucune association ne peut recevoir cette quantite pour le produit et la date choisis. Essayez une autre quantite ou une autre date.");
        return;
      }

      associationSelect.value = String(bestMatch.association_id);
      associationSelect.dispatchEvent(new Event("change", { bubbles: true }));
      const dateNote = pickupIsCurrentMonth
        ? ""
        : " La capacite du mois choisi sera reverifiee par le serveur.";
      showMatcherMessage(
        `${bestMatch.association_nom} est le meilleur destinataire pour ce don (${numberFormat.format(requestedKg)} kg).${dateNote}`
      );
    }

    productSelect.addEventListener("change", () => {
      updateAssociationOptions(true);
      results.hidden = true;
      searchButton.setAttribute("aria-expanded", "false");
    });

    searchButton.addEventListener("click", () => {
      const shouldShow = results.hidden;
      if (shouldShow) {
        renderMatchingAssociations();
      }
      results.hidden = !shouldShow;
      searchButton.setAttribute("aria-expanded", String(shouldShow));
    });
    chooseBestButton.addEventListener("click", chooseBestRecipient);

    quantityInput?.addEventListener("input", () => {
      if (!results.hidden) {
        renderMatchingAssociations();
      }
    });
    pickupDateInput?.addEventListener("change", () => {
      if (!results.hidden) {
        renderMatchingAssociations();
      }
    });

    updateProductOptions();
    updateAssociationOptions(false);
    return;
  }

  const productsData = document.getElementById("produits-par-association");
  if (!productsData) {
    return;
  }

  const productsByAssociation = JSON.parse(productsData.textContent || "{}");
  const allProducts = Object.values(productsByAssociation).reduce(
    (products, associationProducts) => products.concat(associationProducts),
    []
  );

  function updateProducts(clearSelection) {
    const associationId = associationSelect.value;
    const availableProducts =
      associationId === "0"
        ? Array.from(new Set(allProducts))
        : productsByAssociation[associationId] || [];
    const currentProduct = clearSelection ? "" : productSelect.value;

    productSelect.replaceChildren(new Option("Choisir un produit demande...", ""));
    availableProducts.forEach((product) => {
      productSelect.add(new Option(product, product));
    });

    if (currentProduct && !availableProducts.includes(currentProduct)) {
      productSelect.add(
        new Option(`${currentProduct} — a revalider`, currentProduct, true, true)
      );
    } else if (currentProduct) {
      productSelect.value = currentProduct;
    }
  }

  associationSelect.addEventListener("change", () => updateProducts(true));
  updateProducts(false);
})();
