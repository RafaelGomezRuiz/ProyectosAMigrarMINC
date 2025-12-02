import * as msal from "@azure/msal-browser";
import axios from "axios";

const getBaseUrl = (): string => {
  const hostname = window.location.hostname;
  if (hostname === "localhost" || hostname === "127.0.0.1") {
    return "http://127.0.0.1:8000/api";
  } else {
    return "https://api-poa-backend.azurewebsites.net/api";
  }
};

const getRedirectUri = (): string => {
  const hostname = window.location.hostname;
  const protocol = window.location.protocol;
  const port = window.location.port ? `:${window.location.port}` : "";

  if (hostname === "localhost" || hostname === "127.0.0.1") {
    return `${protocol}//${hostname}${port}/auth.html`;
  } else {
    return "https://poa-frontend.azurewebsites.net/auth.html";
  }
};

const msalConfig = {
  auth: {
    clientId: "1b30ca7c-39bd-4746-a8c2-e509bcd28130",
    authority: "https://login.microsoftonline.com/84fd0453-7058-46cc-aed5-d12b401aa79c",
    redirectUri: getRedirectUri(),
  },
  cache: {
    cacheLocation: "localStorage",
    storeAuthStateInCookie: false,
  },
};

const msalInstance = new msal.PublicClientApplication(msalConfig);

async function ensureInitialized() {
  if (!(msalInstance)._initialized) {
    await msalInstance.initialize();
  }
}

export async function loginWithMicrosoft() {
  try {
    await ensureInitialized();

    const loginResponse = await msalInstance.loginPopup({
      scopes: ["openid", "email", "profile"],
      prompt: "select_account",
    });

    console.log("🔵 Microsoft Login:", loginResponse);

    const idToken = loginResponse.idToken;

    const api = getBaseUrl();
    const response = await axios.get(`${api}/auth/microsoft/callback`, {
      headers: { Authorization: `Bearer ${idToken}` },
    });

    console.log("🟢 Backend POA:", response.data);

    const { access_token, user } = response.data;
    localStorage.setItem("token", access_token);
    localStorage.setItem("user", JSON.stringify(user));

    return user;
  } catch (error) {
    console.error("❌ Error MSAL:", error);
    const msg = error.response?.data?.error || error.message;
    throw new Error(msg);
  }
}
