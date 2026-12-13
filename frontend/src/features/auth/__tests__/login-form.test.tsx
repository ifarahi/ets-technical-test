import { screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";

import { renderWithIntl } from "../../../../test/render";
import { login } from "../actions";
import { LoginForm } from "../components/login-form";

jest.mock("../actions", () => ({ login: jest.fn() }));

const loginMock = jest.mocked(login);

describe("LoginForm", () => {
  beforeEach(() => jest.clearAllMocks());

  it("validates on the client before calling the server", async () => {
    renderWithIntl(<LoginForm />);

    await userEvent.click(screen.getByRole("button", { name: "Se connecter" }));

    expect(await screen.findByText("Indiquez votre adresse email.")).toBeInTheDocument();
    expect(screen.getByText("Indiquez votre mot de passe.")).toBeInTheDocument();
    expect(screen.getByLabelText("Adresse email")).toHaveAttribute("aria-invalid", "true");
    expect(loginMock).not.toHaveBeenCalled();
  });

  it("submits credentials with the locale and return path", async () => {
    loginMock.mockResolvedValue({ ok: false, code: "invalid_credentials" });
    renderWithIntl(<LoginForm from="/account" />);

    await userEvent.type(screen.getByLabelText("Adresse email"), "candidate@ets.test");
    await userEvent.type(screen.getByLabelText("Mot de passe"), "wrong");
    await userEvent.click(screen.getByRole("button", { name: "Se connecter" }));

    await waitFor(() =>
      expect(loginMock).toHaveBeenCalledWith(
        { email: "candidate@ets.test", password: "wrong" },
        "fr",
        "/account",
      ),
    );
    expect(await screen.findByText("Email ou mot de passe incorrect.")).toBeInTheDocument();
  });

  it("toggles password visibility", async () => {
    renderWithIntl(<LoginForm />);
    const password = screen.getByLabelText("Mot de passe");

    await userEvent.click(screen.getByRole("button", { name: "Afficher le mot de passe" }));
    expect(password).toHaveAttribute("type", "text");
  });

  it("explains an expired session", () => {
    renderWithIntl(<LoginForm expired />);
    expect(screen.getByRole("alert")).toHaveTextContent("Votre session a expiré");
  });
});
