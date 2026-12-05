// Logika indikator kekuatan kata sandi - dipakai bersama oleh seluruh form
// kata sandi agar aturannya tetap seragam di seluruh aplikasi.
// Aturan sama dengan validasi backend (UserManagementController):
// minimal 10 karakter, huruf besar, huruf kecil, angka, dan karakter unik.

export const usePasswordStrength = () => {
    const passwordStrength = (pwd) => {
        if (!pwd) return { level: 0, label: '', color: 'bg-slate-200' };
        const len = pwd.length;
        const hasUpper = /[A-Z]/.test(pwd);
        const hasLower = /[a-z]/.test(pwd);
        const hasDigit = /\d/.test(pwd);
        const hasSymbol = /[!@#$%^&*?_\-]/.test(pwd);
        const score = (len >= 10 ? 1 : 0) + (hasUpper ? 1 : 0) + (hasLower ? 1 : 0) + (hasDigit ? 1 : 0) + (hasSymbol ? 1 : 0);
        if (score <= 3 || len < 10) return { level: 1, label: 'Rendah', color: 'bg-rose-500' };
        if (score <= 4) return { level: 2, label: 'Sedang', color: 'bg-amber-500' };
        return { level: 3, label: 'Tinggi', color: 'bg-emerald-500' };
    };

    return { passwordStrength };
};
