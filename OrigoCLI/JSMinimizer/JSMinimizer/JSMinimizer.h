#pragma once
#include <string>
#include <filesystem>
#include <fstream>
#include <iostream>

class JSMinimizer
{
private:
    enum class MinimizerState
    {
        InCode,
        InSingleLineComment,
        InMultiLineComment,
        InString
    };
    std::string jsFilePath;

public:
    JSMinimizer(const std::string& jsPath = ""): jsFilePath(jsPath) {};
    void Minimize();
};