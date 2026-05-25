#include "JSMinimizer.h"
#include <sstream>
#include <stdexcept>

void JSMinimizer::Minimize()
{
    if (jsFilePath.empty())
    {
        throw std::runtime_error("Error: Input path is not specified.");
    }

    std::ifstream jsInput(jsFilePath, std::ios::binary);
    if (!jsInput.is_open())
    {
        throw std::runtime_error("Error: Could not open input file for reading: " + jsFilePath);
    }

    std::stringstream buffer;
    buffer << jsInput.rdbuf();
    std::string source = buffer.str();

    // Cloose the input so we can overide the file with the processed text
    jsInput.close();

    std::string result;
    result.reserve(source.size());

    MinimizerState state = MinimizerState::InCode;
    char stringQuoteChar = '\0';

    for (size_t i = 0; i < source.size(); ++i)
    {
        char current = source[i];
        char next = (i + 1 < source.size()) ? source[i + 1] : '\0';

        switch (state)
        {
        case MinimizerState::InCode:
        {
            if (current == '/' && next == '/')
            {
                state = MinimizerState::InSingleLineComment;
                ++i;
            }
            else if (current == '/' && next == '*')
            {
                state = MinimizerState::InMultiLineComment;
                ++i;
            }
            else if (current == '\'' || current == '"' || current == '`')
            {
                state = MinimizerState::InString;
                stringQuoteChar = current;
                result += current;
            }
            else if (std::isspace(static_cast<unsigned char>(current)))
            {
                // Reduce consecutive whitespaces down to a single space
                if (!result.empty() && !std::isspace(static_cast<unsigned char>(result.back())))
                {
                    result += ' ';
                }
            }
            else
            {
                result += current;
            }
            break;
        }

        case MinimizerState::InSingleLineComment:
        {
            if (current == '\n' || current == '\r')
            {
                state = MinimizerState::InCode;
                if (!result.empty() && !std::isspace(static_cast<unsigned char>(result.back())))
                {
                    result += ' ';
                }
            }
            break;
        }

        case MinimizerState::InMultiLineComment:
        {
            if (current == '*' && next == '/')
            {
                state = MinimizerState::InCode;
                ++i;

                if (!result.empty() && !std::isspace(static_cast<unsigned char>(result.back())))
                {
                    result += ' ';
                }
            }
            break;
        }

        case MinimizerState::InString:
        {
            result += current;

			// Handle escaped characters and ensure we don't prematurely exit the string state when matching /" or /'
            if (current == '\\' && next != '\0')
            {
                result += next;
                ++i;
            }
            else if (current == stringQuoteChar)
            {
                state = MinimizerState::InCode;
                stringQuoteChar = '\0';
            }
            break;
        }
        }
    }

    //for (size_t i = 0; i < result.size(); ++i)
        //std::cout << result[i];

    std::ofstream jsOutput(jsFilePath, std::ios::binary | std::ios::trunc);
    if (!jsOutput.is_open())
    {
        throw std::runtime_error("Error: Could not open output file for writing: " + jsFilePath);
    }
    jsOutput << result;
}